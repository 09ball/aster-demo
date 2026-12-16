<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/db.php';

function demo_password(): string
{
    $value = getenv('DEMO_PASSWORD');

    return ($value === false || $value === '') ? DEMO_PASSWORD_DEFAULT : $value;
}

function print_snapshot(array $row, string $heading): void
{
    echo "  {$heading}\n";
    echo '    server ' . ($row['server_name'] ?? '')
        . ' | database ' . ($row['db_name'] ?? '')
        . ' | login ' . ($row['login_name'] ?? '') . "\n";
    echo '    ' . ($row['counts_line'] ?? '') . "\n";
}

function command_check(array $identity): int
{
    echo "Connection OK.\n";
    print_snapshot($identity, 'Identity and row counts (read-only):');
    echo "\nExpected database: " . demo_db_settings()['name'] . "\n";
    echo "Guard: the system databases and names ending in _production are refused.\n";

    return 0;
}

function command_apply(PDO $db): int
{
    $path = __DIR__ . '/../sql/schema.sql';
    echo "Applying {$path}\n";
    $batches = demo_sql_file($db, $path);

    $objects = demo_proc_row('sp_DemoObjectCensus', []);
    $missing = (string) ($objects['missing'] ?? '');

    printf("Ran %d batches. Objects: %d/8 tables, %d function, %d/36 procedures, %d view, %d trigger.\n",
        $batches, (int) ($objects['tables'] ?? 0), (int) ($objects['functions'] ?? 0),
        (int) ($objects['procedures'] ?? 0), (int) ($objects['views'] ?? 0),
        (int) ($objects['triggers'] ?? 0));
    if ($missing !== '') {
        echo "  Missing: {$missing}\n";
    }
    print_snapshot(demo_proc_row('sp_DemoIdentity', []) ?? [], 'After apply:');

    return 0;
}

function command_seed(PDO $db): int
{
    $summary = demo_proc_row('sp_DemoSeedSummary', []);
    $users = (int) ($summary['users'] ?? 0);

    if ($users > 0) {
        fwrite(STDERR, "The demo tables already contain data ({$users} user rows).\n");
        fwrite(STDERR, "Reset the presentation state with: --apply --seed (the audit log is append-only, so its rows go with the tables).\n");
        return 1;
    }

    $hash = password_hash(demo_password(), PASSWORD_DEFAULT);
    $path = __DIR__ . '/../sql/seed.sql';

    echo "Seeding {$path}\n";
    $batches = demo_sql_file($db, $path, static fn (string $sql): string => str_replace('__PASSWORD_HASH__', $hash, $sql));

    $state = demo_proc_row('sp_DemoSeedSummary', []);

    printf("Ran %d batches. users=%d reports=%d documents=%d audit_rows=%d reference=%s\n",
        $batches, (int) ($state['users'] ?? 0), (int) ($state['reports'] ?? 0),
        (int) ($state['documents'] ?? 0), (int) ($state['audit_rows'] ?? 0),
        (string) ($state['reference'] ?? ''));
    echo "Demo accounts: student@aster.example and officer@aster.example (sign-in password: README.md or DEMO_PASSWORD).\n";

    return 0;
}

function check(callable $body, string $fallback): array
{
    try {
        $result = $body();

        return [
            'label' => (string) ($result['label'] ?? $fallback),
            'passed' => true,
            'detail' => (string) ($result['detail'] ?? ''),
        ];
    } catch (Throwable $failure) {
        return ['label' => $fallback, 'passed' => false, 'detail' => $failure->getMessage()];
    }
}

function command_verify(array $identity): int
{
    echo "Verifying every object on database " . demo_db_settings()['name'] . ".\n";
    print_snapshot($identity, 'Before verify:');
    echo "\n";

    $results = [];

    $results[] = check(function (): array {
        $row = demo_proc_row('sp_DemoObjectCensus', []);

        if ((int) ($row['tables'] ?? 0) !== 8 || (int) ($row['functions'] ?? 0) !== 1
            || (int) ($row['procedures'] ?? 0) !== 36 || (int) ($row['views'] ?? 0) !== 1
            || (int) ($row['triggers'] ?? 0) !== 1) {
            throw new RuntimeException('missing objects: ' . json_encode($row));
        }

        return [
            'label' => 'objects exist (8 tables, fn, 36 procs, view, trigger)',
            'detail' => '8 tables, 1 function, 36 procedures, 1 view, 1 trigger',
        ];
    }, 'objects check');

    $summary = demo_proc_row('sp_DemoSeedSummary', []);
    $student = (int) ($summary['student_id'] ?? 0);
    $officer = (int) ($summary['officer_id'] ?? 0);
    $results[] = check(function () use ($student, $officer): array {
        if ($student < 1 || $officer < 1) {
            throw new RuntimeException('run --seed first: a student and an officer account are required');
        }

        return [
            'label' => 'seeded accounts present',
            'detail' => "student={$student} officer={$officer}",
        ];
    }, 'accounts check');

    $results[] = check(function (): array {
        $row = demo_proc_row('sp_VerifyFormatReference', [2026, 42]);

        return ['label' => (string) ($row['label'] ?? 'function check'), 'detail' => (string) ($row['detail'] ?? '')];
    }, 'function check');

    $reportId = 0;
    $reportReference = '';
    $results[] = check(function () use ($student, &$reportId, &$reportReference): array {
        $row = demo_proc_row('sp_VerifySubmitReport', [$student]);

        $reportId = (int) ($row['report_id'] ?? 0);
        if ($reportId < 1) {
            throw new RuntimeException('the procedure returned no report id');
        }

        $reportReference = (string) ($row['reference'] ?? '');

        return ['label' => (string) ($row['label'] ?? 'submit check'), 'detail' => (string) ($row['detail'] ?? '')];
    }, 'submit check');

    $results[] = check(function () use ($reportId, $officer): array {
        if ($reportId < 1) {
            throw new RuntimeException('no report from the previous step');
        }

        $row = demo_proc_row('sp_VerifyAcknowledgeReport', [$officer, $reportId]);

        return ['label' => (string) ($row['label'] ?? 'acknowledge check'), 'detail' => (string) ($row['detail'] ?? '')];
    }, 'acknowledge check');

    $caseId = 0;
    $docketNumber = '';
    $results[] = check(function () use ($reportId, $officer, &$caseId, &$docketNumber): array {
        if ($reportId < 1) {
            throw new RuntimeException('no acknowledged report to docket');
        }

        $row = demo_proc_row('sp_VerifyDocketReport', [$officer, $reportId, 'academic_integrity']);

        $caseId = (int) ($row['case_id'] ?? 0);
        $docketNumber = (string) ($row['docket_number'] ?? '');

        return ['label' => (string) ($row['label'] ?? 'docket check'), 'detail' => (string) ($row['detail'] ?? '')];
    }, 'docket check');

    $results[] = check(function () use ($reportId, $docketNumber): array {
        if ($docketNumber === '') {
            throw new RuntimeException('no docket from the previous step');
        }

        $row = demo_proc_row('sp_VerifyReportView', [$reportId, $docketNumber]);

        return ['label' => (string) ($row['label'] ?? 'view check'), 'detail' => (string) ($row['detail'] ?? '')];
    }, 'view check');

    $results[] = check(function () use ($caseId, $officer): array {
        if ($caseId < 1) {
            throw new RuntimeException('no case from the previous step');
        }

        $row = demo_proc_row('sp_VerifyActivityCorrection', [$officer, $caseId]);

        return ['label' => (string) ($row['label'] ?? 'activity check'), 'detail' => (string) ($row['detail'] ?? '')];
    }, 'activity check');

    $results[] = check(function () use ($caseId, $officer): array {
        if ($caseId < 1) {
            throw new RuntimeException('no case from the previous step');
        }

        $row = demo_proc_row('sp_VerifyCloseCase', [$officer, $caseId]);

        return ['label' => (string) ($row['label'] ?? 'close check'), 'detail' => (string) ($row['detail'] ?? '')];
    }, 'close check');

    $results[] = check(function (): array {
        $row = demo_proc_row('sp_VerifyAuditAppendOnly', []);

        return ['label' => (string) ($row['label'] ?? 'trigger check'), 'detail' => (string) ($row['detail'] ?? '')];
    }, 'trigger check');

    return finish_verify($results, demo_proc_row('sp_DemoIdentity', []) ?? []);
}

function finish_verify(array $results, array $after): int
{
    $failed = 0;
    foreach ($results as $result) {
        printf("%s  %s\n        %s\n", $result['passed'] ? 'PASS' : 'FAIL', $result['label'], $result['detail']);
        if (! $result['passed']) {
            $failed++;
        }
    }

    echo "\n";
    print_snapshot($after, 'After verify:');
    echo "\n" . (count($results) - $failed) . ' of ' . count($results) . " checks passed.\n";

    return $failed === 0 ? 0 : 1;
}

function main(array $arguments): int
{
    $commands = array_values(array_filter($arguments, static fn (string $a): bool => str_starts_with($a, '--')));

    if ($commands === [] || in_array('--help', $commands, true) || in_array('-h', $commands, true)) {
        echo <<<'TEXT'
Aster Grievance Portal database tool

  php bin/db.php --check    connection, database identity and row counts (read-only)
  php bin/db.php --apply    install sql/schema.sql: drop and recreate the tables and procedures
  php bin/db.php --seed     install sql/seed.sql: 2 accounts + 1 acknowledged report (clean tables only)
  php bin/db.php --verify   exercise the function, the procedures and the trigger; one line each
  php bin/db.php --help

Environment (required): DEMO_DB_HOST DEMO_DB_NAME DEMO_DB_USER DEMO_DB_PASS
Optional: DEMO_PASSWORD (throwaway sign-in password, default DemoOnly!ChangeMe)
The tool refuses the system databases and names ending in _production.
A presentation reset is the two commands: --apply --seed

TEXT;
        return 0;
    }

    try {
        $db = demo_pdo();

        $status = 0;
        $identity = [];
        foreach ($commands as $command) {
            if ($command !== '--apply') {
                $identity = demo_assert_identity($db);
            }

            $status = match ($command) {
                '--check' => command_check($identity),
                '--apply' => command_apply($db),
                '--seed' => command_seed($db),
                '--verify' => command_verify($identity),
                default => throw new InvalidArgumentException("Unknown command {$command}"),
            };
            if ($status !== 0) {
                return $status;
            }
        }

        return $status;
    } catch (DemoSetupError $failure) {
        fwrite(STDERR, $failure->getMessage() . "\n");
        return 2;
    } catch (Throwable $failure) {
        fwrite(STDERR, 'FAILED: ' . $failure->getMessage() . "\n");
        return 1;
    }
}

exit(main(array_slice($argv, 1)));
