<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';
require __DIR__ . '/../src/support.php';
require __DIR__ . '/../src/repo.php';
require __DIR__ . '/../src/auth.php';
require __DIR__ . '/../src/actions.php';
require __DIR__ . '/../src/pages.php';

$route = isset($_GET['r']) ? (string) $_GET['r'] : '';
$action = isset($_POST['action']) ? (string) $_POST['action'] : '';

function render_setup_error(string $message): void
{
    http_response_code(503);
    $body = '<header class="page__header"><div>'
        . '<p class="meta">Aster Grievance Portal</p>'
        . '<h1 class="page-title">The demo database is not reachable</h1>'
        . '</div></header>'
        . '<div class="alert alert-danger"><p><strong>' . e($message) . '</strong></p></div>'
        . '<section class="card card--pad">'
        . '<h2 class="section-title">Start the demo with the database settings in the environment</h2>'
        . '<pre class="code-block"><code>export DEMO_DB_HOST=localhost'
        . "\n" . 'export DEMO_DB_NAME=aster_demo'
        . "\n" . 'export DEMO_DB_USER=…'
        . "\n" . 'export DEMO_DB_PASS=…'
        . "\n" . 'php -S 127.0.0.1:8088 -t demo-public/public</code></pre>'
        . '<p class="meta">The app reads only DEMO_DB_* variables and never falls back to another database. '
        . 'Create and seed the schema first with <code>php demo-public/bin/db.php --apply --seed</code>.</p>'
        . '</section>';

    render('Database not reachable', '', $body, false);
}

try {
    if ($action !== '') {
        handle_action($action);
    }

    if ($route === '' || $route === 'home') {
        if (! signed_in()) {
            redirect('login');
        }
        page_home();
    } elseif ($route === 'login') {
        page_login();
    } elseif ($route === 'logout') {
        sign_out();
        flash('info', 'You have signed out.');
        redirect('login');
    } elseif ($route === 'report-new') {
        page_report_new();
    } elseif ($route === 'reports') {
        page_reports();
    } elseif ($route === 'report') {
        page_report();
    } elseif ($route === 'cases') {
        page_cases();
    } elseif ($route === 'case') {
        page_case();
    } elseif ($route === 'audit') {
        page_audit();
    } elseif ($route === 'handbook') {
        page_handbook();
    } else {
        http_response_code(404);
        render_error('Page not found', 'There is no page at that address.');
    }
} catch (UserError $failure) {
    flash('danger', $failure->getMessage());
    if (! signed_in()) {
        redirect('login');
    }
    redirect_to(safe_back());
} catch (SetupError $failure) {
    render_setup_error($failure->getMessage());
} catch (PDOException $failure) {
    error_log('Aster demo database error: ' . $failure->getMessage());
    http_response_code(500);
    render_error('The database refused the request', $failure->getMessage());
} catch (Throwable $failure) {
    error_log('Aster demo error: ' . $failure->getMessage());
    http_response_code(500);
    render_error('Something went wrong', $failure->getMessage());
}
