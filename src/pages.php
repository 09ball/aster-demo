<?php

declare(strict_types=1);

function render(string $title, string $active, string $body, bool $signedIn = true): void
{
    $user = $signedIn ? current_user() : null;
    $flashes = take_flash();
    $nav = [];

    if ($user !== null) {
        if ((string) $user['role'] === 'student') {
            $nav['home'] = 'Dashboard';
            $nav['report-new'] = 'New report';
        } else {
            $nav['home'] = 'Dashboard';
            $nav['reports'] = 'Reports';
            $nav['cases'] = 'Cases';
            $nav['audit'] = 'Audit trail';
        }
        $nav['handbook'] = 'Handbook';
    }

    header('Content-Type: text/html; charset=UTF-8');
    ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · Aster Grievance Portal</title>
    <link rel="stylesheet" href="/assets/app.css">
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>
<header class="app-bar">
    <div class="app-bar__inner<?= $user === null ? ' app-bar__inner--plain' : '' ?>">
        <a class="app-bar__brand" href="<?= e($user === null ? url('login') : url('home')) ?>">
            <span class="app-bar__name">Aster</span>
            <span class="app-bar__org">Aster University · Grievance Portal</span>
        </a>
        <?php if ($user !== null): ?>
            <nav class="app-nav" aria-label="Main">
                <ul class="app-nav__list">
                    <?php foreach ($nav as $route => $label): ?>
                        <li>
                            <a class="app-nav__link" href="<?= e(url($route)) ?>"<?= $active === $route ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </nav>
            <div class="app-bar__tools">
                <span class="app-bar__who">
                    <span class="app-bar__who-name"><?= e($user['name']) ?></span>
                    <span class="app-bar__who-role"><?= e(role_label((string) $user['role'])) ?></span>
                </span>
                <a class="btn btn-sm btn-secondary" href="<?= e(url('logout')) ?>">Sign out</a>
            </div>
        <?php endif; ?>
    </div>
</header>

<main id="main" class="page">
    <?php foreach ($flashes as $flash): ?>
        <div class="alert alert-<?= e($flash['tone']) ?>" role="status"><?= e($flash['message']) ?></div>
    <?php endforeach; ?>
    <?= $body ?>
</main>

<script src="/assets/app.js" defer></script>
</body>
</html>
    <?php
}

function render_error(string $title, string $message): void
{
    $back = isset($_SESSION['user_id']) ? 'home' : 'login';

    $body = '<header class="page__header"><div>'
        . '<h1 class="page-title">' . e($title) . '</h1>'
        . '</div></header>'
        . '<div class="alert alert-warn">' . e($message) . '</div>'
        . '<p><a class="back-link" href="' . e(url($back)) . '">← Back</a></p>';

    render($title, '', $body, false);
    exit;
}

function page_login(): void
{
    if (signed_in()) {
        redirect('home');
    }

    $body = <<<'HTML'
    <header class="page__header">
        <div>
            <h1 class="page-title">Sign in</h1>
            <p class="lede">Two seeded accounts stand in for the two portal roles. The student files a report; the Grievance Office verifies, returns or acknowledges it, dockets it, and records case activities.</p>
        </div>
    </header>
    <div class="auth-grid">
        <form class="card card--pad" method="post" action="index.php">
            <input type="hidden" name="action" value="login">
            <div class="field">
                <label class="label" for="email">Email</label>
                <input class="input" id="email" name="email" type="email" autocomplete="username" required autofocus>
            </div>
            <div class="field">
                <label class="label" for="password">Password</label>
                <input class="input" id="password" name="password" type="password" autocomplete="current-password" required>
            </div>
            <div class="form-actions">
                <button class="btn btn-primary" type="submit">Sign in</button>
            </div>
        </form>
        <section class="card card--pad demo-accounts" aria-labelledby="demo-accounts-title">
            <h2 class="section-title" id="demo-accounts-title">Seeded accounts</h2>
            <ul class="plain-list">
                <li><code>student@aster.example</code><span>student</span></li>
                <li><code>officer@aster.example</code><span>Grievance Office</span></li>
            </ul>
            <p class="meta">Shared demo password: <code>@@PASSWORD@@</code></p>
            <p class="meta">Passwords are stored as salted hashes and checked when you sign in.</p>
        </section>
    </div>
    HTML;

    render('Sign in', '', str_replace('@@PASSWORD@@', e(demo_password_hint()), $body), false);
}

function page_home(): void
{
    $user = require_user();

    if ((string) $user['role'] === 'student') {
        render_student_home($user);

        return;
    }

    render_officer_home();
}

function render_student_home(array $user): void
{
    $reports = reports_for_user((int) $user['id']);

    ob_start();
    ?>
    <header class="page__header">
        <div>
            <h1 class="page-title">My reports</h1>
            <p class="lede">Each report gets a reference such as <code>AGR-R-2026-000001</code>. A returned report can be corrected and resubmitted without losing its reference or its history.</p>
        </div>
        <a class="btn btn-primary" href="<?= e(url('report-new')) ?>">New report</a>
    </header>

    <?php if ($reports === []): ?>
        <div class="empty">
            <p>You have not filed a report yet.</p>
            <p class="meta">Use <strong>New report</strong> to file one. The submit path writes the report, its documents and its audit entry together.</p>
        </div>
    <?php else: ?>
        <div class="table-card">
            <table class="data-table data-table--stack">
                <thead>
                    <tr>
                        <th scope="col">Reference</th>
                        <th scope="col">Status</th>
                        <th scope="col">Submitted</th>
                        <th scope="col">Signed complaint</th>
                        <th scope="col">Docket</th>
                        <th scope="col">Last activity</th>
                        <th scope="col"><span class="sr-only">Open</span></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($reports as $report): ?>
                    <tr>
                        <th scope="row"><a class="table-link" href="<?= e(url('report', ['id' => $report['report_id']])) ?>"><?= e($report['reference']) ?></a></th>
                        <td data-label="Status"><?= pill(filing_status_tone((string) $report['filing_status']), filing_status_label((string) $report['filing_status'])) ?></td>
                        <td data-label="Submitted"><time datetime="<?= e((string) $report['submitted_at']) ?>"><?= e(demo_time((string) $report['submitted_at'])) ?></time></td>
                        <td data-label="Signed complaint"><?= $report['signed_verification'] === null ? pill('neutral', 'Superseded') : pill(verification_tone((string) $report['signed_verification']), verification_label((string) $report['signed_verification'])) ?></td>
                        <td data-label="Docket"><?= $report['docket_number'] === null ? '<span class="meta">—</span>' : '<span class="ref">' . e($report['docket_number']) . '</span>' ?></td>
                        <td data-label="Last activity"><?= $report['last_activity_title'] === null ? '<span class="meta">—</span>' : e((string) $report['last_activity_title']) . '<br><span class="meta">' . e(demo_date((string) $report['last_activity_on'])) . '</span>' ?></td>
                        <td class="data-table__action"><a class="btn btn-sm btn-secondary" href="<?= e(url('report', ['id' => $report['report_id']])) ?>">Open</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <?php
    render('My reports', 'home', (string) ob_get_clean());
}

function render_officer_home(): void
{
    $counts = dashboard_counts();
    $queue = array_slice(officer_queue(), 0, 8);

    ob_start();
    ?>
    <header class="page__header">
        <div>
            <h1 class="page-title">Dashboard</h1>
            <p class="lede">Verify the signed complaint, return or acknowledge the report, then docket an acknowledged report into a case and record what happens next.</p>
        </div>
        <a class="btn btn-secondary" href="<?= e(url('reports')) ?>">Open the register</a>
    </header>

    <section class="stat-grid" aria-label="Counts">
        <div class="card stat">
            <span class="stat__value"><?= $counts['submitted'] ?? 0 ?></span>
            <span class="stat__label">Awaiting verification</span>
        </div>
        <div class="card stat">
            <span class="stat__value"><?= $counts['returned'] ?? 0 ?></span>
            <span class="stat__label">Returned to the complainant</span>
        </div>
        <div class="card stat">
            <span class="stat__value"><?= $counts['awaiting_docket'] ?? 0 ?></span>
            <span class="stat__label">Acknowledged, not docketed</span>
        </div>
        <div class="card stat">
            <span class="stat__value"><?= $counts['open_cases'] ?? 0 ?></span>
            <span class="stat__label">Open cases</span>
        </div>
        <div class="card stat">
            <span class="stat__value"><?= $counts['closed_cases'] ?? 0 ?></span>
            <span class="stat__label">Closed cases</span>
        </div>
        <div class="card stat">
            <span class="stat__value"><?= $counts['activities'] ?? 0 ?></span>
            <span class="stat__label">Open activities</span>
        </div>
        <div class="card stat">
            <span class="stat__value"><?= $counts['audit_rows'] ?? 0 ?></span>
            <span class="stat__label">Audit rows (append-only)</span>
        </div>
    </section>

    <h2 class="section-title">Next in the queue</h2>
    <?php if ($queue === []): ?>
        <div class="empty"><p>The register is empty.</p></div>
    <?php else: ?>
        <div class="table-card">
            <table class="data-table data-table--stack">
                <thead>
                    <tr>
                        <th scope="col">Reference</th>
                        <th scope="col">Reporter</th>
                        <th scope="col">Status</th>
                        <th scope="col">Submitted</th>
                        <th scope="col">Signed complaint</th>
                        <th scope="col">Docket</th>
                        <th scope="col"><span class="sr-only">Open</span></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($queue as $report): ?>
                    <tr>
                        <th scope="row"><a class="table-link" href="<?= e(url('report', ['id' => $report['report_id']])) ?>"><?= e($report['reference']) ?></a></th>
                        <td data-label="Reporter"><?= e($report['reporter_name']) ?></td>
                        <td data-label="Status"><?= pill(filing_status_tone((string) $report['filing_status']), filing_status_label((string) $report['filing_status'])) ?></td>
                        <td data-label="Submitted"><time datetime="<?= e((string) $report['submitted_at']) ?>"><?= e(demo_time((string) $report['submitted_at'])) ?></time></td>
                        <td data-label="Signed complaint"><?= $report['signed_verification'] === null ? pill('neutral', '—') : pill(verification_tone((string) $report['signed_verification']), verification_label((string) $report['signed_verification'])) ?></td>
                        <td data-label="Docket"><?= $report['docket_number'] === null ? '<span class="meta">—</span>' : '<span class="ref">' . e($report['docket_number']) . '</span>' ?></td>
                        <td class="data-table__action"><a class="btn btn-sm btn-primary" href="<?= e(url('report', ['id' => $report['report_id']])) ?>">Review</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <?php
    render('Dashboard', 'home', (string) ob_get_clean());
}

function page_report_new(): void
{
    $user = require_role('student');
    $priorId = isset($_GET['prior_report_id']) ? (int) $_GET['prior_report_id'] : 0;
    $prior = null;
    $detail = null;

    if ($priorId > 0) {
        $prior = find_report($priorId);
        $detail = find_report_detail($priorId);

        if ($prior === null || $detail === null) {
            render_error('Report not found', 'There is no report with that id.');
        }
        if ((int) $prior['reporter_user_id'] !== (int) $user['id']) {
            http_response_code(403);
            render_error('Not your report', 'A student can only correct their own report.');
        }
        if ((string) $prior['filing_status'] !== 'returned') {
            render_error('Nothing to correct', 'Only a returned report can be corrected. ' . $prior['reference'] . ' is ' . filing_status_label((string) $prior['filing_status']) . '.');
        }
    }

    $narrative = $detail['narrative'] ?? '';
    $incidentDate = $detail['incident_date'] ?? '';
    $incidentPlace = $detail['incident_place'] ?? '';
    $people = $detail['people_involved'] ?? '';

    ob_start();
    ?>
    <header class="page__header">
        <div>
            <h1 class="page-title"><?= $priorId > 0 ? 'Correct and resubmit ' . e((string) $prior['reference']) : 'File a report' ?></h1>
            <p class="lede">The submit form writes the report, its upload attempt, the signed complaint and the audit row in one transaction. No file is uploaded: the demo stores the path and the size the form names.</p>
        </div>
    </header>

    <form class="card card--pad form-card" method="post" action="index.php">
        <input type="hidden" name="action" value="submit">
        <?php if ($priorId > 0): ?>
            <input type="hidden" name="prior_report_id" value="<?= $priorId ?>">
            <div class="alert alert-info">Correction of <strong><?= e((string) $prior['reference']) ?></strong>. The previous signed complaint is superseded; the reference and the docket history stay the same.</div>
        <?php endif; ?>

        <p class="required-legend"><span class="required-mark" aria-hidden="true">*</span> Required</p>

        <div class="field">
            <label class="label" for="narrative">Narrative <span class="required-mark" aria-hidden="true">*</span> <span class="hint">(required, up to 10,000 characters)</span></label>
            <textarea class="input" id="narrative" name="narrative" rows="7" maxlength="10000" required><?= e((string) $narrative) ?></textarea>
        </div>

        <div class="field-row">
            <div class="field">
                <label class="label" for="incident_date">Incident date</label>
                <input class="input" id="incident_date" name="incident_date" type="date" value="<?= e((string) $incidentDate) ?>">
            </div>
            <div class="field">
                <label class="label" for="incident_place">Incident place</label>
                <input class="input" id="incident_place" name="incident_place" type="text" maxlength="255" value="<?= e((string) $incidentPlace) ?>">
            </div>
        </div>

        <div class="field">
            <label class="label" for="people_involved">People involved <span class="hint">(optional, up to 2,000 characters)</span></label>
            <input class="input" id="people_involved" name="people_involved" type="text" maxlength="2000" value="<?= e((string) $people) ?>">
        </div>

        <div class="field-row">
            <div class="field">
                <label class="label" for="supporting_count">Supporting documents</label>
                <select class="input" id="supporting_count" name="supporting_count">
                    <?php for ($i = 0; $i <= 4; $i++): ?>
                        <option value="<?= $i ?>"><?= $i ?> supporting document<?= $i === 1 ? '' : 's' ?></option>
                    <?php endfor; ?>
                </select>
                <p class="hint">The signed complaint is always attached: 1 signed + the chosen count = 1 to 5 files.</p>
            </div>
            <div class="field">
                <label class="label" for="signed_size">Signed complaint size (bytes) <span class="required-mark" aria-hidden="true">*</span></label>
                <input class="input" id="signed_size" name="signed_size" type="number" min="1" max="10485760" value="51200" required>
                <p class="hint">Between 1 byte and 10 MB, checked when the report is saved.</p>
            </div>
        </div>

        <div class="form-actions">
            <button class="btn btn-primary" type="submit"><?= $priorId > 0 ? 'Resubmit for verification' : 'Submit report' ?></button>
            <a class="btn btn-secondary" href="<?= e(url('home')) ?>">Cancel</a>
        </div>
    </form>
    <?php
    render($priorId > 0 ? 'Correct a report' : 'New report', 'report-new', (string) ob_get_clean());
}

function page_reports(): void
{
    require_role('officer');

    $status = isset($_GET['status']) ? (string) $_GET['status'] : 'all';
    $rows = officer_queue();

    if ($status !== 'all') {
        $rows = array_values(array_filter($rows, static fn (array $row): bool => (string) $row['filing_status'] === $status));
    }

    $counts = dashboard_counts();
    $tabs = [
        'all' => 'All',
        'submitted' => 'Submitted (' . ($counts['submitted'] ?? 0) . ')',
        'returned' => 'Returned (' . ($counts['returned'] ?? 0) . ')',
        'acknowledged' => 'Acknowledged (' . ($counts['awaiting_docket'] ?? 0) . ' un-docketed)',
    ];

    ob_start();
    ?>
    <header class="page__header">
        <div>
            <h1 class="page-title">Reports</h1>
            <p class="lede">One row per report, with the reporter, the case, the latest attempt, the current signed complaint and the latest return.</p>
        </div>
    </header>

    <nav class="section-tabs" aria-label="Filter by status">
        <ul>
            <?php foreach ($tabs as $key => $label): ?>
                <li><a class="section-tab" href="<?= e(url('reports', $key === 'all' ? [] : ['status' => $key])) ?>"<?= $status === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?></a></li>
            <?php endforeach; ?>
        </ul>
    </nav>

    <?php if ($rows === []): ?>
        <div class="empty"><p>No reports match this filter.</p></div>
    <?php else: ?>
        <div class="table-card">
            <table class="data-table data-table--stack">
                <thead>
                    <tr>
                        <th scope="col">Reference</th>
                        <th scope="col">Reporter</th>
                        <th scope="col">Status</th>
                        <th scope="col">Attempt</th>
                        <th scope="col">Signed complaint</th>
                        <th scope="col">Return reason</th>
                        <th scope="col">Docket</th>
                        <th scope="col"><span class="sr-only">Open</span></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $report): ?>
                    <tr>
                        <th scope="row"><a class="table-link" href="<?= e(url('report', ['id' => $report['report_id']])) ?>"><?= e($report['reference']) ?></a></th>
                        <td data-label="Reporter"><?= e($report['reporter_name']) ?></td>
                        <td data-label="Status"><?= pill(filing_status_tone((string) $report['filing_status']), filing_status_label((string) $report['filing_status'])) ?></td>
                        <td data-label="Attempt"><?= $report['submission_id'] === null ? '<span class="meta">—</span>' : e(submission_kind_label((string) $report['submission_kind'])) . '<br><span class="meta">' . (int) $report['submission_count'] . ' total</span>' ?></td>
                        <td data-label="Signed complaint"><?= $report['signed_verification'] === null ? pill('neutral', '—') : pill(verification_tone((string) $report['signed_verification']), verification_label((string) $report['signed_verification'])) ?></td>
                        <td data-label="Return reason"><?= $report['return_reason'] === null ? '<span class="meta">—</span>' : e(return_reason_label((string) $report['return_reason'])) ?></td>
                        <td data-label="Docket"><?= $report['docket_number'] === null ? '<span class="meta">—</span>' : '<span class="ref">' . e($report['docket_number']) . '</span>' ?></td>
                        <td class="data-table__action"><a class="btn btn-sm btn-secondary" href="<?= e(url('report', ['id' => $report['report_id']])) ?>">Open</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <?php
    render('Reports', 'reports', (string) ob_get_clean());
}

function page_report(): void
{
    $user = require_user();
    $reportId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
    $report = find_report($reportId);
    $detail = find_report_detail($reportId);

    if ($report === null || $detail === null) {
        http_response_code(404);
        render_error('Report not found', 'There is no report with that id.');
    }

    if ((string) $user['role'] === 'student' && (int) $report['reporter_user_id'] !== (int) $user['id']) {
        http_response_code(403);
        render_error('Not your report', 'A student can only open their own reports.');
    }

    $documents = documents_for_report($reportId);
    $submissions = submissions_for_report($reportId);
    $returns = returns_for_report($reportId);
    $audit = audit_for_entity('report', $reportId);
    $backUrl = (string) $user['role'] === 'officer' ? url('reports') : url('home');

    ob_start();
    ?>
    <p><a class="back-link" href="<?= e($backUrl) ?>">← <?= (string) $user['role'] === 'officer' ? 'Report register' : 'My reports' ?></a></p>

    <header class="page__header">
        <div>
            <h1 class="page-title ref"><?= e($report['reference']) ?></h1>
            <p class="meta">
                Filed by <strong><?= e($report['reporter_name']) ?></strong> (<?= e($report['reporter_email']) ?>)
                · submitted <?= e(demo_time((string) $report['submitted_at'])) ?>
            </p>
        </div>
        <div class="pill-row">
            <?= pill(filing_status_tone((string) $report['filing_status']), filing_status_label((string) $report['filing_status'])) ?>
            <?= $report['signed_verification'] === null ? pill('neutral', 'No active signed complaint') : pill(verification_tone((string) $report['signed_verification']), 'Signed complaint: ' . verification_label((string) $report['signed_verification'])) ?>
            <?php if ($report['docket_number'] !== null): ?>
                <?= pill('brand', 'Docketed') ?>
            <?php endif; ?>
            <?php if ($report['case_outcome'] !== null): ?>
                <?= pill('neutral', 'Closed') ?>
            <?php endif; ?>
        </div>
    </header>

    <div class="report-layout<?= (string) $user['role'] === 'officer' ? ' report-layout--actions' : '' ?>">
        <div class="report-layout__details">
            <section class="card card--pad">
                <h2 class="section-title">The complaint</h2>
                <dl class="details">
                    <dt>Incident date</dt><dd><?= $detail['incident_date'] === null ? '<span class="meta">Not given</span>' : e(demo_date((string) $detail['incident_date'])) ?></dd>
                    <dt>Incident place</dt><dd><?= $detail['incident_place'] === null ? '<span class="meta">Not given</span>' : e((string) $detail['incident_place']) ?></dd>
                    <dt>People involved</dt><dd><?= $detail['people_involved'] === null ? '<span class="meta">Not given</span>' : e((string) $detail['people_involved']) ?></dd>
                    <dt>Filing date</dt><dd><?= $report['filed_on'] === null ? '<span class="meta">—</span>' : e(demo_date((string) $report['filed_on'])) . ' <span class="meta">(the acknowledgment date in university time, UTC+8)</span>' ?></dd>
                    <dt>Received</dt><dd><?= $report['received_at'] === null ? '<span class="meta">—</span>' : e(demo_time((string) $report['received_at'])) ?></dd>
                    <dt>Docket</dt><dd><?= $report['docket_number'] === null ? '<span class="meta">Not docketed</span>' : '<a class="link ref" href="' . e(url('case', ['id' => $report['case_file_id']])) . '">' . e($report['docket_number']) . '</a> ' . pill('info', case_type_label((string) $report['case_type'])) ?></dd>
                    <?php if ($report['case_outcome'] !== null): ?>
                        <dt>Outcome</dt><dd><?= pill(case_outcome_tone((string) $report['case_outcome']), case_outcome_label((string) $report['case_outcome'])) ?></dd>
                        <dt>Closed</dt><dd><?= e(demo_time((string) $report['case_closed_at'])) ?></dd>
                        <dt>Outcome notes</dt><dd><?= nl2br(e((string) $report['case_outcome_notes'])) ?></dd>
                    <?php endif; ?>
                </dl>
                <h3 class="subsection-title">Narrative</h3>
                <p class="prose narrative"><?= nl2br(e((string) $detail['narrative'])) ?></p>
            </section>

            <section class="card card--pad">
                <h2 class="section-title">Documents</h2>
                <div class="table-card table-card--flush">
                    <table class="data-table data-table--stack">
                        <thead>
                            <tr>
                                <th scope="col">Kind</th>
                                <th scope="col">Name</th>
                                <th scope="col">Size</th>
                                <th scope="col">Verification</th>
                                <th scope="col">Uploaded</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($documents as $document): ?>
                            <tr<?= $document['superseded_at'] !== null ? ' class="is-muted"' : '' ?>>
                                <th scope="row"><?= e(document_kind_label((string) $document['kind'])) ?></th>
                                <td data-label="Name"><code class="path"><?= e((string) $document['original_name']) ?></code></td>
                                <td data-label="Size"><?= number_format((int) $document['size_bytes']) ?> B</td>
                                <td data-label="Verification">
                                    <?= pill(verification_tone((string) $document['verification']), verification_label((string) $document['verification'])) ?>
                                    <?php if ($document['superseded_at'] !== null): ?><?= pill('neutral', 'Superseded') ?><?php endif; ?>
                                </td>
                                <td data-label="Uploaded"><?= e(demo_time((string) $document['uploaded_at'])) ?><?php if ($document['verified_by_name'] !== null): ?><br><span class="meta">by <?= e((string) $document['verified_by_name']) ?></span><?php endif; ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <p class="hint">Only one current signed complaint is kept per report.</p>
            </section>

            <section class="card card--pad">
                <h2 class="section-title">Upload attempts</h2>
                <div class="table-card table-card--flush">
                    <table class="data-table data-table--stack">
                        <thead>
                            <tr>
                                <th scope="col">Attempt</th>
                                <th scope="col">Kind</th>
                                <th scope="col">Files</th>
                                <th scope="col">Bytes</th>
                                <th scope="col">Submitted</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($submissions as $submission): ?>
                            <tr>
                                <th scope="row">#<?= (int) $submission['id'] ?></th>
                                <td data-label="Kind"><?= e(submission_kind_label((string) $submission['kind'])) ?></td>
                                <td data-label="Files"><?= (int) $submission['file_count'] ?></td>
                                <td data-label="Bytes"><?= number_format((int) $submission['total_bytes']) ?></td>
                                <td data-label="Submitted"><?= e(demo_time((string) $submission['submitted_at'])) ?> <span class="meta">by <?= e((string) $submission['submitted_by_name']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <?php if ($returns !== []): ?>
                <section class="card card--pad">
                    <h2 class="section-title">Returns</h2>
                    <?php foreach ($returns as $return): ?>
                        <div class="return-note">
                            <p><?= pill('danger', return_reason_label((string) $return['reason'])) ?> <span class="meta"><?= e(demo_time((string) $return['returned_at'])) ?> by <?= e((string) $return['returned_by_name']) ?> · attempt #<?= (int) $return['report_submission_id'] ?></span></p>
                            <?php if ($return['explanation'] !== null): ?><p class="prose"><?= e((string) $return['explanation']) ?></p><?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </section>
            <?php endif; ?>

            <section class="card card--pad">
                <h2 class="section-title">Audit trail for this report</h2>
                <p class="meta">Every entry is append-only: rows can be added but never changed or removed.</p>
                <div class="table-card table-card--flush">
                    <table class="data-table data-table--stack">
                        <thead>
                            <tr>
                                <th scope="col">When</th>
                                <th scope="col">Action</th>
                                <th scope="col">Actor</th>
                                <th scope="col">Detail (identifiers only)</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($audit as $entry): ?>
                            <tr>
                                <th scope="row"><time datetime="<?= e((string) $entry['occurred_at']) ?>"><?= e(demo_time((string) $entry['occurred_at'])) ?></time></th>
                                <td data-label="Action"><?= pill(audit_action_tone((string) $entry['action']), audit_action_label((string) $entry['action'])) ?></td>
                                <td data-label="Actor"><?= e((string) ($entry['actor_name'] ?? 'system')) ?><br><span class="meta"><?= e((string) ($entry['actor_role'] ?? '')) ?></span></td>
                                <td data-label="Detail"><code class="detail"><?= e((string) ($entry['detail'] ?? '—')) ?></code></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <?php if ((string) $user['role'] === 'officer'): ?>
            <aside class="report-actions" aria-label="Actions">
                <div class="report-actions__scroll">
                    <?php if ((string) $report['filing_status'] === 'submitted'): ?>
                        <section class="card card--pad">
                            <h2 class="section-title">Acknowledge</h2>
                            <p class="meta">Verifies the current signed complaint and sets the filing date to today in university time (UTC+8). Both changes and the audit row are one transaction.</p>
                            <form method="post" action="index.php">
                                <input type="hidden" name="action" value="acknowledge">
                                <input type="hidden" name="report_id" value="<?= (int) $report['report_id'] ?>">
                                <input type="hidden" name="back" value="<?= e(url('report', ['id' => $report['report_id']])) ?>">
                                <button class="btn btn-primary btn-block" type="submit">Acknowledge report</button>
                            </form>
                        </section>

                        <section class="card card--pad">
                            <h2 class="section-title">Return</h2>
                            <form method="post" action="index.php">
                                <input type="hidden" name="action" value="return">
                                <input type="hidden" name="report_id" value="<?= (int) $report['report_id'] ?>">
                                <input type="hidden" name="back" value="<?= e(url('report', ['id' => $report['report_id']])) ?>">
                                <p class="required-legend"><span class="required-mark" aria-hidden="true">*</span> Required</p>
                                <div class="field">
                                    <label class="label" for="reason">Reason <span class="required-mark" aria-hidden="true">*</span></label>
                                    <select class="input" id="reason" name="reason" required>
                                        <?php foreach (RETURN_REASONS as $reason): ?>
                                            <option value="<?= e($reason) ?>"><?= e(return_reason_label($reason)) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="field">
                                    <label class="label" for="explanation">Explanation <span class="required-mark" id="explanation-required" aria-hidden="true" hidden>*</span> <span class="hint">(required for Other)</span></label>
                                    <textarea class="input" id="explanation" name="explanation" rows="3" maxlength="2000"></textarea>
                                </div>
                                <button class="btn btn-danger btn-block" type="submit">Return to complainant</button>
                            </form>
                        </section>
                    <?php elseif ((string) $report['filing_status'] === 'acknowledged' && $report['case_file_id'] === null): ?>
                        <section class="card card--pad">
                            <h2 class="section-title">Docket</h2>
                            <p class="meta">Opens a case, links this report, records the first filing activity and writes two audit rows — all in one transaction.</p>
                            <form method="post" action="index.php">
                                <input type="hidden" name="action" value="docket">
                                <input type="hidden" name="report_id" value="<?= (int) $report['report_id'] ?>">
                                <input type="hidden" name="back" value="<?= e(url('report', ['id' => $report['report_id']])) ?>">
                                <p class="required-legend"><span class="required-mark" aria-hidden="true">*</span> Required</p>
                                <div class="field">
                                    <label class="label" for="type">Case type <span class="required-mark" aria-hidden="true">*</span></label>
                                    <select class="input" id="type" name="type" required>
                                        <?php foreach (CASE_TYPES as $type): ?>
                                            <option value="<?= e($type) ?>"><?= e(case_type_label($type)) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <button class="btn btn-primary btn-block" type="submit">Open a case from this report</button>
                            </form>
                        </section>
                    <?php elseif ($report['case_file_id'] !== null): ?>
                        <section class="card card--pad">
                            <h2 class="section-title">Case</h2>
                            <p class="meta">This report is part of <a class="link ref" href="<?= e(url('case', ['id' => $report['case_file_id']])) ?>"><?= e((string) $report['docket_number']) ?></a>.</p>
                            <a class="btn btn-secondary btn-block" href="<?= e(url('case', ['id' => $report['case_file_id'], 'tab' => 'activities'])) ?>">Open the case</a>
                        </section>
                    <?php endif; ?>

                    <?php if ((string) $report['filing_status'] === 'returned'): ?>
                        <section class="card card--pad">
                            <h2 class="section-title">Awaiting the complainant</h2>
                            <p class="meta">The report is returned. The complainant corrects it; the reference and the history stay.</p>
                        </section>
                    <?php endif; ?>
                </div>
            </aside>
        <?php elseif ((string) $report['filing_status'] === 'returned'): ?>
            <aside class="report-actions" aria-label="Actions">
                <div class="report-actions__scroll">
                    <section class="card card--pad">
                        <h2 class="section-title">Correct and resubmit</h2>
                        <p class="meta">Fix what the Grievance Office asked for. The previous signed complaint is superseded and the report goes back to <strong>Submitted</strong>.</p>
                        <a class="btn btn-primary btn-block" href="<?= e(url('report-new', ['prior_report_id' => $reportId])) ?>">Correct report</a>
                    </section>
                    <section class="card card--pad">
                        <h2 class="section-title">Why it was returned</h2>
                        <?php foreach ($returns as $return): ?>
                            <p><?= pill('danger', return_reason_label((string) $return['reason'])) ?></p>
                            <?php if ($return['explanation'] !== null): ?><p class="prose"><?= e((string) $return['explanation']) ?></p><?php endif; ?>
                        <?php endforeach; ?>
                    </section>
                </div>
            </aside>
        <?php endif; ?>
    </div>
    <?php
    render('Report ' . $report['reference'], 'reports', (string) ob_get_clean());
}

function page_cases(): void
{
    require_role('officer');
    $cases = all_cases();

    ob_start();
    ?>
    <header class="page__header">
        <div>
            <h1 class="page-title">Cases</h1>
            <p class="lede">A case is opened from an acknowledged report. Its docket number is <code>AGR-C-YYYY-NNNNNN</code>, unique by year and sequence.</p>
        </div>
    </header>

    <?php if ($cases === []): ?>
        <div class="empty">
            <p>No case has been opened yet.</p>
            <p class="meta">Acknowledge a submitted report, then use <strong>Docket</strong> on its page.</p>
        </div>
    <?php else: ?>
        <div class="table-card">
            <table class="data-table data-table--stack">
                <thead>
                    <tr>
                        <th scope="col">Docket</th>
                        <th scope="col">Type</th>
                        <th scope="col">Stage</th>
                        <th scope="col">Outcome</th>
                        <th scope="col">Opened</th>
                        <th scope="col">Reports</th>
                        <th scope="col">Activities</th>
                        <th scope="col"><span class="sr-only">Open</span></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($cases as $case): ?>
                    <tr>
                        <th scope="row"><a class="table-link ref" href="<?= e(url('case', ['id' => $case['id']])) ?>"><?= e((string) $case['docket_number']) ?></a></th>
                        <td data-label="Type"><?= e(case_type_label((string) $case['type'])) ?></td>
                        <td data-label="Stage"><?= pill(case_stage_tone((string) $case['stage']), case_stage_label((string) $case['stage'])) ?></td>
                        <td data-label="Outcome"><?= $case['outcome'] === null ? '<span class="meta">—</span>' : pill(case_outcome_tone((string) $case['outcome']), case_outcome_label((string) $case['outcome'])) ?></td>
                        <td data-label="Opened"><?= e(demo_time((string) $case['opened_at'])) ?><br><span class="meta">by <?= e((string) $case['opened_by_name']) ?></span></td>
                        <td data-label="Reports"><?= (int) $case['report_count'] ?></td>
                        <td data-label="Activities"><?= (int) $case['activity_count'] ?></td>
                        <td class="data-table__action"><a class="btn btn-sm btn-secondary" href="<?= e(url('case', ['id' => $case['id']])) ?>">Open</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <?php
    render('Cases', 'cases', (string) ob_get_clean());
}

function page_case(): void
{
    require_role('officer');

    $caseId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
    $tab = isset($_GET['tab']) ? (string) $_GET['tab'] : 'overview';
    $case = find_case($caseId);

    if ($case === null) {
        http_response_code(404);
        render_error('Case not found', 'There is no case with that id.');
    }

    if (! in_array($tab, ['overview', 'activities', 'audit'], true)) {
        $tab = 'overview';
    }

    $reports = reports_for_case($caseId);
    $activities = activities_for_case($caseId);
    $audit = audit_for_case($caseId);
    $closed = (string) $case['stage'] === 'closed';

    ob_start();
    ?>
    <p><a class="back-link" href="<?= e(url('cases')) ?>">← Cases</a></p>

    <header class="page__header">
        <div>
            <h1 class="page-title ref"><?= e((string) $case['docket_number']) ?></h1>
            <p class="meta">Opened <?= e(demo_time((string) $case['opened_at'])) ?> by <?= e((string) $case['opened_by_name']) ?></p>
        </div>
        <div class="pill-row">
            <?= pill(case_stage_tone((string) $case['stage']), case_stage_label((string) $case['stage'])) ?>
            <?= pill('brand', case_type_label((string) $case['type'])) ?>
        </div>
    </header>

    <nav class="section-tabs" aria-label="Case sections">
        <ul>
            <li><a class="section-tab" href="<?= e(url('case', ['id' => $caseId, 'tab' => 'overview'])) ?>"<?= $tab === 'overview' ? ' aria-current="page"' : '' ?>>Overview</a></li>
            <li><a class="section-tab" href="<?= e(url('case', ['id' => $caseId, 'tab' => 'activities'])) ?>"<?= $tab === 'activities' ? ' aria-current="page"' : '' ?>>Activities (<?= count($activities) ?>)</a></li>
            <li><a class="section-tab" href="<?= e(url('case', ['id' => $caseId, 'tab' => 'audit'])) ?>"<?= $tab === 'audit' ? ' aria-current="page"' : '' ?>>Audit trail</a></li>
        </ul>
    </nav>

    <?php if ($tab === 'overview'): ?>
        <section class="card card--pad">
            <h2 class="section-title">The case</h2>
            <dl class="details">
                <dt>Summary</dt><dd><?= $case['summary'] === null ? '<span class="meta">—</span>' : e((string) $case['summary']) ?></dd>
                <dt>Reports linked</dt><dd><?= count($reports) ?></dd>
                <dt>Opened</dt><dd><?= e(demo_time((string) $case['opened_at'])) ?></dd>
                <?php if ($closed): ?>
                    <dt>Outcome</dt><dd><?= pill(case_outcome_tone((string) $case['outcome']), case_outcome_label((string) $case['outcome'])) ?></dd>
                    <dt>Closed</dt><dd><?= e(demo_time((string) $case['closed_at'])) ?> <span class="meta">by <?= e((string) $case['closed_by_name']) ?></span></dd>
                    <dt>Outcome notes</dt><dd><?= nl2br(e((string) $case['outcome_notes'])) ?></dd>
                <?php endif; ?>
            </dl>
        </section>

        <?php if (! $closed): ?>
            <section class="card card--pad">
                <h2 class="section-title">Close the case</h2>
                <p class="meta">Closing is final: a closed case cannot be reopened and its activities are frozen. Any scheduled activity must be resolved or cancelled first.</p>
                <form method="post" action="index.php">
                    <input type="hidden" name="action" value="close_case">
                    <input type="hidden" name="case_file_id" value="<?= $caseId ?>">
                    <input type="hidden" name="back" value="<?= e(url('case', ['id' => $caseId])) ?>">
                    <p class="required-legend"><span class="required-mark" aria-hidden="true">*</span> Required</p>
                    <div class="field">
                        <label class="label" for="close-outcome">Outcome <span class="required-mark" aria-hidden="true">*</span></label>
                        <select class="input" id="close-outcome" name="outcome" required>
                            <option value="">Choose an outcome</option>
                            <?php foreach (CASE_OUTCOMES as $outcome): ?>
                                <option value="<?= e($outcome) ?>"><?= e(case_outcome_label($outcome)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label class="label" for="close-notes">Outcome notes <span class="required-mark" aria-hidden="true">*</span> <span class="hint">(the complainant will read these on their report page)</span></label>
                        <textarea class="input" id="close-notes" name="outcome_notes" rows="4" maxlength="2000" required></textarea>
                    </div>
                    <div class="form-actions">
                        <button class="btn btn-danger" type="submit">Close case</button>
                    </div>
                </form>
            </section>
        <?php endif; ?>

        <section class="card card--pad">
            <h2 class="section-title">Linked reports</h2>
            <div class="table-card table-card--flush">
                <table class="data-table data-table--stack">
                    <thead>
                        <tr>
                            <th scope="col">Reference</th>
                            <th scope="col">Reporter</th>
                            <th scope="col">Status</th>
                            <th scope="col">Filed on</th>
                            <th scope="col"><span class="sr-only">Open</span></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($reports as $report): ?>
                        <tr>
                            <th scope="row"><a class="table-link" href="<?= e(url('report', ['id' => $report['report_id']])) ?>"><?= e($report['reference']) ?></a></th>
                            <td data-label="Reporter"><?= e($report['reporter_name']) ?></td>
                            <td data-label="Status"><?= pill(filing_status_tone((string) $report['filing_status']), filing_status_label((string) $report['filing_status'])) ?></td>
                            <td data-label="Filed on"><?= e(demo_date((string) $report['filed_on'])) ?></td>
                            <td class="data-table__action"><a class="btn btn-sm btn-secondary" href="<?= e(url('report', ['id' => $report['report_id']])) ?>">Open</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

    <?php elseif ($tab === 'activities'): ?>
        <?php render_activities($caseId, $activities, $closed); ?>
    <?php else: ?>
        <section class="card card--pad">
            <h2 class="section-title">Audit trail for this case</h2>
            <p class="meta">Entries recorded against this case, newest first.</p>
            <div class="table-card table-card--flush">
                <table class="data-table data-table--stack">
                    <thead>
                        <tr>
                            <th scope="col">When</th>
                            <th scope="col">Action</th>
                            <th scope="col">Actor</th>
                            <th scope="col">Detail</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($audit as $entry): ?>
                        <tr>
                            <th scope="row"><time datetime="<?= e((string) $entry['occurred_at']) ?>"><?= e(demo_time((string) $entry['occurred_at'])) ?></time></th>
                            <td data-label="Action"><?= pill(audit_action_tone((string) $entry['action']), audit_action_label((string) $entry['action'])) ?></td>
                            <td data-label="Actor"><?= e((string) ($entry['actor_name'] ?? 'system')) ?></td>
                            <td data-label="Detail"><code class="detail"><?= e((string) ($entry['detail'] ?? '—')) ?></code></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>
    <?php
    render('Case ' . $case['docket_number'], 'cases', (string) ob_get_clean());
}

function render_activities(int $caseId, array $activities, bool $closed): void
{
    $corrections = array_values(array_filter($activities, static fn (array $row): bool => $row['original_id'] !== null));
    $today = demo_now()->format('Y-m-d');

    ?>
    <section class="card card--pad">
        <h2 class="section-title">Corrections, original beside replacement</h2>
        <p class="meta">A corrected entry keeps the voided original beside its replacement. The voided original stays as history; the replacement is a new row in the same case.</p>
        <?php if ($corrections === []): ?>
            <div class="empty"><p>No activity has been corrected yet. Record one, then use <strong>Correct this activity</strong>.</p></div>
        <?php else: ?>
            <ul class="correction-list">
                <?php foreach ($corrections as $row): ?>
                    <li class="card correction">
                        <div class="correction__side correction__side--voided">
                            <p class="meta">Voided original · #<?= (int) $row['original_id'] ?></p>
                            <p class="correction__title"><?= e((string) $row['original_title']) ?></p>
                            <p class="meta"><?= e(demo_date((string) $row['original_activity_on'])) ?> · <?= e(activity_status_label((string) $row['original_status'])) ?></p>
                            <p class="correction__reason"><?= e((string) $row['original_void_reason']) ?></p>
                        </div>
                        <div class="correction__arrow" aria-hidden="true">→</div>
                        <div class="correction__side">
                            <p class="meta">Replacement · #<?= (int) $row['id'] ?></p>
                            <p class="correction__title"><?= e((string) $row['title']) ?></p>
                            <p class="meta"><?= e(demo_date((string) $row['activity_on'])) ?> · <?= e(activity_status_label((string) $row['status'])) ?></p>
                            <?= pill('neutral', 'Replaces #' . (int) $row['supersedes_id']) ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="card card--pad">
        <h2 class="section-title">All activities</h2>
        <div class="table-card table-card--flush">
            <table class="data-table data-table--stack">
                <thead>
                    <tr>
                        <th scope="col">Date</th>
                        <th scope="col">Activity</th>
                        <th scope="col">Status</th>
                        <th scope="col">Recorded by</th>
                        <th scope="col">Result</th>
                        <th scope="col">Correction</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($activities as $activity): ?>
                    <tr<?= $activity['voided_at'] !== null ? ' class="is-voided"' : '' ?>>
                        <th scope="row"><time datetime="<?= e((string) $activity['activity_on']) ?>"><?= e(demo_date((string) $activity['activity_on'])) ?></time>
                            <?php if ($activity['activity_time'] !== null): ?><br><span class="meta"><?= e(substr((string) $activity['activity_time'], 0, 5)) ?></span><?php endif; ?>
                        </th>
                        <td data-label="Activity">
                            <span class="meta">#<?= (int) $activity['id'] ?></span>
                            <?= pill('neutral', activity_kind_label((string) $activity['kind'])) ?>
                            <span class="activity-title"><?= e((string) $activity['title']) ?></span>
                        </td>
                        <td data-label="Status">
                            <?php if ($activity['voided_at'] !== null): ?>
                                <?= pill('neutral', 'Voided', true) ?>
                            <?php else: ?>
                                <?= pill(activity_status_tone((string) $activity['status']), activity_status_label((string) $activity['status'])) ?>
                            <?php endif; ?>
                        </td>
                        <td data-label="Recorded by"><?= e((string) $activity['recorded_by_name']) ?><?php if ($activity['voided_by_name'] !== null): ?><br><span class="meta">voided by <?= e((string) $activity['voided_by_name']) ?></span><?php endif; ?></td>
                        <td data-label="Result"><?= $activity['result_notes'] === null ? '<span class="meta">—</span>' : e((string) $activity['result_notes']) ?></td>
                        <td data-label="Correction">
                            <?php if ($activity['original_id'] !== null): ?>
                                <span class="meta">Replaces #<?= (int) $activity['original_id'] ?>:</span> <?= e((string) $activity['original_title']) ?><br>
                                <span class="meta">Void reason: <?= e((string) $activity['original_void_reason']) ?></span>
                            <?php elseif ($activity['replacement_id'] !== null): ?>
                                <span class="meta">Replaced by #<?= (int) $activity['replacement_id'] ?></span>
                            <?php else: ?>
                                <?php if ($activity['voided_at'] === null && ! $closed): ?>
                                    <details class="activity-correct">
                                        <summary class="btn-link">Correct this activity</summary>
                                        <form class="correct-form" method="post" action="index.php">
                                            <input type="hidden" name="action" value="correct_activity">
                                            <input type="hidden" name="activity_id" value="<?= (int) $activity['id'] ?>">
                                            <input type="hidden" name="back" value="<?= e(url('case', ['id' => $caseId, 'tab' => 'activities'])) ?>">
                                            <p class="required-legend"><span class="required-mark" aria-hidden="true">*</span> Required</p>
                                            <div class="field">
                                                <label class="label" for="title-<?= (int) $activity['id'] ?>">Title <span class="required-mark" aria-hidden="true">*</span></label>
                                                <input class="input" id="title-<?= (int) $activity['id'] ?>" name="title" type="text" maxlength="160" value="<?= e((string) $activity['title']) ?>" required>
                                            </div>
                                            <div class="field-row">
                                                <div class="field">
                                                    <label class="label" for="kind-<?= (int) $activity['id'] ?>">Kind <span class="required-mark" aria-hidden="true">*</span></label>
                                                    <select class="input" id="kind-<?= (int) $activity['id'] ?>" name="kind" required>
                                                        <?php foreach (ACTIVITY_KINDS as $kind): ?>
                                                            <option value="<?= e($kind) ?>"<?= $activity['kind'] === $kind ? ' selected' : '' ?>><?= e(activity_kind_label($kind)) ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div class="field">
                                                    <label class="label" for="status-<?= (int) $activity['id'] ?>">Status <span class="required-mark" aria-hidden="true">*</span></label>
                                                    <select class="input" id="status-<?= (int) $activity['id'] ?>" name="status" required>
                                                        <?php foreach (ACTIVITY_STATUSES as $status): ?>
                                                            <option value="<?= e($status) ?>"<?= $activity['status'] === $status ? ' selected' : '' ?>><?= e(activity_status_label($status)) ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="field-row">
                                                <div class="field">
                                                    <label class="label" for="date-<?= (int) $activity['id'] ?>">Date <span class="required-mark" aria-hidden="true">*</span></label>
                                                    <input class="input" id="date-<?= (int) $activity['id'] ?>" name="activity_on" type="date" value="<?= e((string) $activity['activity_on']) ?>" required>
                                                </div>
                                                <div class="field">
                                                    <label class="label" for="time-<?= (int) $activity['id'] ?>">Time</label>
                                                    <input class="input" id="time-<?= (int) $activity['id'] ?>" name="activity_time" type="time" value="<?= $activity['activity_time'] === null ? '' : e(substr((string) $activity['activity_time'], 0, 5)) ?>">
                                                </div>
                                            </div>
                                            <div class="field">
                                                <label class="label" for="notes-<?= (int) $activity['id'] ?>">Result notes</label>
                                                <textarea class="input" id="notes-<?= (int) $activity['id'] ?>" name="result_notes" rows="2" maxlength="2000"><?= e((string) ($activity['result_notes'] ?? '')) ?></textarea>
                                            </div>
                                            <div class="field">
                                                <label class="label" for="void-<?= (int) $activity['id'] ?>">Reason for the correction <span class="required-mark" aria-hidden="true">*</span> <span class="hint">(kept on the voided entry)</span></label>
                                                <input class="input" id="void-<?= (int) $activity['id'] ?>" name="void_reason" type="text" maxlength="2000" required>
                                            </div>
                                            <button class="btn btn-danger btn-sm" type="submit">Void and replace</button>
                                        </form>
                                    </details>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="hint">A voided entry keeps its row; an entry can be replaced only once.</p>
    </section>

    <?php if ($closed): ?>
        <div class="alert alert-info">This case is closed. Its activities are frozen: none can be recorded or corrected.</div>
    <?php else: ?>
    <section class="card card--pad">
        <h2 class="section-title">Record an activity</h2>
        <form method="post" action="index.php">
            <input type="hidden" name="action" value="record_activity">
            <input type="hidden" name="case_file_id" value="<?= $caseId ?>">
            <input type="hidden" name="back" value="<?= e(url('case', ['id' => $caseId, 'tab' => 'activities'])) ?>">
            <p class="required-legend"><span class="required-mark" aria-hidden="true">*</span> Required</p>
            <div class="field">
                <label class="label" for="new-title">Title <span class="required-mark" aria-hidden="true">*</span></label>
                <input class="input" id="new-title" name="title" type="text" maxlength="160" required>
            </div>
            <div class="field-row">
                <div class="field">
                    <label class="label" for="new-kind">Kind <span class="required-mark" aria-hidden="true">*</span></label>
                    <select class="input" id="new-kind" name="kind" required>
                        <?php foreach (ACTIVITY_KINDS as $kind): ?>
                            <option value="<?= e($kind) ?>"><?= e(activity_kind_label($kind)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label class="label" for="new-status">Status <span class="required-mark" aria-hidden="true">*</span></label>
                    <select class="input" id="new-status" name="status" required>
                        <?php foreach (ACTIVITY_STATUSES as $status): ?>
                            <option value="<?= e($status) ?>"><?= e(activity_status_label($status)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="field-row">
                <div class="field">
                    <label class="label" for="new-date">Date <span class="required-mark" aria-hidden="true">*</span></label>
                    <input class="input" id="new-date" name="activity_on" type="date" value="<?= e($today) ?>" required>
                </div>
                <div class="field">
                    <label class="label" for="new-time">Time</label>
                    <input class="input" id="new-time" name="activity_time" type="time">
                </div>
            </div>
            <div class="field">
                <label class="label" for="new-notes">Result notes</label>
                <textarea class="input" id="new-notes" name="result_notes" rows="2" maxlength="2000"></textarea>
            </div>
            <div class="field">
                <label class="label" for="new-people">People note <span class="hint">(optional)</span></label>
                <input class="input" id="new-people" name="people_note" type="text" maxlength="500">
            </div>
            <div class="form-actions">
                <button class="btn btn-primary" type="submit">Record activity</button>
            </div>
        </form>
        <p class="hint">A <strong>held</strong> activity dated in the future is refused by the form.</p>
    </section>
    <?php endif; ?>
    <?php
}

function page_audit(): void
{
    require_role('officer');
    $rows = audit_recent();

    ob_start();
    ?>
    <header class="page__header">
        <div>
            <h1 class="page-title">Audit trail</h1>
            <p class="lede">Every write above recorded its audit entry inside the same transaction. The database refuses any change or removal of an audit row; the verifier proves it.</p>
        </div>
    </header>

    <div class="table-card">
        <table class="data-table data-table--stack">
            <thead>
                <tr>
                    <th scope="col">When</th>
                    <th scope="col">Action</th>
                    <th scope="col">Actor</th>
                    <th scope="col">Entity</th>
                    <th scope="col">Case</th>
                    <th scope="col">Detail (identifiers only)</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $entry): ?>
                <tr>
                    <th scope="row"><time datetime="<?= e((string) $entry['occurred_at']) ?>"><?= e(demo_time((string) $entry['occurred_at'], 'j M Y, H:i:s')) ?></time></th>
                    <td data-label="Action"><?= pill(audit_action_tone((string) $entry['action']), audit_action_label((string) $entry['action'])) ?></td>
                    <td data-label="Actor"><?= e((string) ($entry['actor_name'] ?? 'system')) ?><br><span class="meta"><?= e((string) ($entry['actor_role'] ?? '')) ?></span></td>
                    <td data-label="Entity"><span class="meta"><?= e((string) ($entry['entity_type'] ?? '—')) ?> #<?= $entry['entity_id'] === null ? '—' : (int) $entry['entity_id'] ?></span></td>
                    <td data-label="Case"><?= $entry['case_file_id'] === null ? '<span class="meta">—</span>' : '#' . (int) $entry['case_file_id'] ?></td>
                    <td data-label="Detail"><code class="detail"><?= e((string) ($entry['detail'] ?? '—')) ?></code></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
    render('Audit trail', 'audit', (string) ob_get_clean());
}

function handbook_provisions(): array
{
    return [
        '4.1' => [
            'title' => 'Respectful Conduct',
            'text' => 'Students treat every member of the university community with courtesy, in person and online, and keep disagreement about ideas separate from the person holding them.',
        ],
        '4.2' => [
            'title' => 'Academic Integrity',
            'text' => 'Work submitted for assessment must be the student’s own. Collaboration, sources and tools may be used only where the course outline allows it, and must be acknowledged.',
        ],
        '4.3' => [
            'title' => 'Use of University Facilities',
            'text' => 'Rooms, equipment and campus networks are shared resources. They may be used only for the purposes they were provided for, and access given to one person may not be passed to another.',
        ],
        '4.4' => [
            'title' => 'Harassment and Intimidation',
            'text' => 'Threats, unwanted contact and repeated targeting of another person are prohibited on campus, at university events and through university communication channels.',
        ],
        '4.5' => [
            'title' => 'Privacy and Personal Data',
            'text' => 'Private conversations, images and records belonging to others may not be collected, shared or published without their consent, and official records may not be disclosed outside the process that holds them.',
        ],
        '4.6' => [
            'title' => 'Reporting in Good Faith',
            'text' => 'Concerns are raised honestly and without retaliation against anyone involved. A knowingly false report is itself a breach of this chapter.',
        ],
    ];
}

function page_handbook(): void
{
    require_user();
    $provisions = handbook_provisions();

    ob_start();
    ?>
    <header class="page__header">
        <div>
            <h1 class="page-title">Chapter 4 · Student Conduct</h1>
            <p class="lede">Six provisions, 4.1 to 4.6. This page is static content: it is written into the page, not read from the database.</p>
        </div>
    </header>

    <section class="card card--pad">
        <h2 class="section-title">Provisions</h2>
        <dl class="details">
            <?php foreach ($provisions as $number => $provision): ?>
                <dt><?= e($number) ?> · <?= e($provision['title']) ?></dt>
                <dd><?= e($provision['text']) ?></dd>
            <?php endforeach; ?>
        </dl>
        <p class="hint">Aster University and the Aster Student Handbook are fictional; this page exists for the demo.</p>
    </section>
    <?php
    render('Student Handbook', 'handbook', (string) ob_get_clean());
}
