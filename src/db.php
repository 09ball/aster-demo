<?php

declare(strict_types=1);

const DEMO_PASSWORD_DEFAULT = 'DemoOnly!ChangeMe';

const DEMO_PROCEDURES = [
    'sp_DemoIdentity' => 0,
    'sp_DemoObjectCensus' => 0,
    'sp_DemoSeedSummary' => 0,

    'sp_UserGetById' => 1,
    'sp_UserGetByEmail' => 1,
    'sp_AuditRecordAuth' => 4,

    'sp_ReportGet' => 1,
    'sp_ReportGetDetail' => 1,
    'sp_ReportListForUser' => 1,
    'sp_ReportListQueue' => 0,
    'sp_ReportListDocuments' => 1,
    'sp_ReportListSubmissions' => 1,
    'sp_ReportListReturns' => 1,
    'sp_CaseList' => 0,
    'sp_CaseGet' => 1,
    'sp_ReportListForCase' => 1,
    'sp_CaseListActivities' => 1,
    'sp_AuditListForEntity' => 3,
    'sp_AuditListForCase' => 2,
    'sp_AuditListRecent' => 1,
    'sp_DashboardCounts' => 0,

    'sp_ReturnReport' => 5,
    'sp_AcknowledgeReport' => 3,
    'sp_RecordActivity' => 10,
    'sp_CorrectActivity' => 11,
    'sp_CloseCase' => 5,
    'sp_SubmitReport' => 8,
    'sp_DocketReport' => 3,

    'sp_VerifyFormatReference' => 2,
    'sp_VerifySubmitReport' => 1,
    'sp_VerifyAcknowledgeReport' => 2,
    'sp_VerifyDocketReport' => 3,
    'sp_VerifyReportView' => 2,
    'sp_VerifyActivityCorrection' => 2,
    'sp_VerifyCloseCase' => 2,
    'sp_VerifyAuditAppendOnly' => 0,
];

class DemoSetupError extends RuntimeException
{
}

final class SetupError extends DemoSetupError
{
}

function demo_db_setting(string $key): string
{
    $value = getenv('DEMO_DB_' . $key);

    return $value === false ? '' : trim($value);
}

function demo_db_settings(): array
{
    $settings = [
        'host' => demo_db_setting('HOST'),
        'name' => demo_db_setting('NAME'),
        'user' => demo_db_setting('USER'),
        'pass' => demo_db_setting('PASS'),
    ];

    $missing = [];
    foreach ($settings as $key => $value) {
        if ($value === '') {
            $missing[] = 'DEMO_DB_' . strtoupper($key);
        }
    }

    if ($missing !== []) {
        throw new DemoSetupError(
            'Missing environment: ' . implode(', ', $missing)
            . '. Start the demo with the four DEMO_DB_* variables set (see README.md).'
        );
    }

    return $settings;
}

function demo_pdo(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $settings = demo_db_settings();
    $name = strtolower($settings['name']);

    if (in_array($name, ['master', 'model', 'msdb', 'tempdb'], true)
        || str_ends_with($name, '_production')) {
        throw new DemoSetupError(
            'Refusing to use the database [' . $settings['name'] . ']. Point the demo at a database of its own.'
        );
    }

    $server = $settings['host'];
    if (! str_contains($server, ',') && ! str_contains($server, '\\')) {
        $server .= ',1433';
    }

    $dsn = "sqlsrv:Server={$server};Database={$settings['name']};TrustServerCertificate=yes;LoginTimeout=8;Encrypt=yes";

    try {
        $pdo = new PDO($dsn, $settings['user'], $settings['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    } catch (PDOException $failure) {
        throw new DemoSetupError(
            'Cannot connect to SQL Server at ' . $settings['host'] . ' into database ' . $settings['name']
            . '. Driver said: ' . $failure->getMessage()
        );
    }

    return $pdo;
}

function demo_proc_on(PDO $pdo, string $name, array $params): PDOStatement
{
    if (! array_key_exists($name, DEMO_PROCEDURES)) {
        throw new InvalidArgumentException("Unknown demo procedure [{$name}].");
    }

    $values = array_values($params);
    if (count($values) !== DEMO_PROCEDURES[$name]) {
        throw new InvalidArgumentException(
            "Procedure [{$name}] takes " . DEMO_PROCEDURES[$name]
            . ' parameters; ' . count($values) . ' given.'
        );
    }

    $marks = $values === [] ? '' : implode(', ', array_fill(0, count($values), '?'));

    $statement = $pdo->prepare('EXEC dbo.' . $name . ($marks === '' ? '' : ' ' . $marks));
    $statement->execute($values);

    return $statement;
}

function demo_proc(string $name, array $params): PDOStatement
{
    return demo_proc_on(demo_db(), $name, $params);
}

function demo_drain(PDOStatement $statement): void
{
    while ($statement->nextRowset()) {
    }
}

function demo_proc_row_on(PDO $pdo, string $name, array $params): ?array
{
    $statement = demo_proc_on($pdo, $name, $params);
    $row = $statement->fetch();
    demo_drain($statement);

    return is_array($row) ? $row : null;
}

function demo_proc_row(string $name, array $params): ?array
{
    return demo_proc_row_on(demo_db(), $name, $params);
}

function demo_proc_rows(string $name, array $params): array
{
    $statement = demo_proc($name, $params);
    $rows = $statement->fetchAll();
    demo_drain($statement);

    return $rows;
}

function demo_error_code(PDOException $failure): int
{
    return isset($failure->errorInfo[1]) ? (int) $failure->errorInfo[1] : 0;
}

function demo_assert_identity(PDO $pdo): array
{
    try {
        $row = demo_proc_row_on($pdo, 'sp_DemoIdentity', []);
    } catch (PDOException $failure) {
        if (demo_error_code($failure) === 2812) {
            throw new DemoSetupError('The demo schema is not installed; run ./run.sh --reset.');
        }
        throw $failure;
    }

    $actual = (string) ($row['db_name'] ?? '');
    $expected = demo_db_settings()['name'];

    if (strcasecmp($actual, $expected) !== 0) {
        throw new DemoSetupError("Connected to [{$actual}] but DEMO_DB_NAME is [{$expected}]. Stopping.");
    }

    return $row ?? [];
}

function demo_db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    try {
        $connection = demo_pdo();
        demo_assert_identity($connection);
    } catch (DemoSetupError $failure) {
        throw new SetupError($failure->getMessage());
    }

    $pdo = $connection;

    return $pdo;
}

function demo_split_batches(string $sql): array
{
    $parts = preg_split('/^[ \t]*GO[ \t]*$/mi', $sql) ?: [];
    $batches = [];

    foreach ($parts as $part) {
        $statements = trim(preg_replace('/\r\n?/', "\n", $part) ?? '');
        if ($statements !== '') {
            $batches[] = $statements;
        }
    }

    return $batches;
}

function demo_sql_file(PDO $pdo, string $path, ?callable $transform = null): int
{
    if (! is_file($path)) {
        throw new RuntimeException("SQL file not found: {$path}");
    }

    $sql = (string) file_get_contents($path);
    if ($transform !== null) {
        $sql = (string) $transform($sql);
    }

    $batches = demo_split_batches($sql);
    $done = 0;

    foreach ($batches as $index => $batch) {
        try {
            $pdo->exec($batch);
            $done++;
        } catch (PDOException $failure) {
            throw new RuntimeException('Batch ' . ($index + 1) . " failed:\n" . $failure->getMessage(), 0, $failure);
        }
    }

    return $done;
}
