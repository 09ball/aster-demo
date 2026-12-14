<?php

declare(strict_types=1);

function current_user(): ?array
{
    static $user = null;
    static $loaded = false;

    if ($loaded) {
        return $user;
    }

    $loaded = true;

    if (! isset($_SESSION['user_id'])) {
        return null;
    }

    $row = demo_proc_row('sp_UserGetById', [(int) $_SESSION['user_id']]);

    if ($row === null || (int) $row['is_active'] !== 1) {
        unset($_SESSION['user_id'], $_SESSION['role']);

        return null;
    }

    $user = $row;

    return $user;
}

function signed_in(): bool
{
    return current_user() !== null;
}

function user_role(): string
{
    return (string) (current_user()['role'] ?? '');
}

function is_student(): bool
{
    return user_role() === 'student';
}

function is_officer(): bool
{
    return user_role() === 'officer';
}

function require_user(): array
{
    $user = current_user();
    if ($user === null) {
        flash('info', 'Please sign in to continue.');
        redirect('login');
    }

    return $user;
}

function require_role(string ...$roles): array
{
    $user = require_user();
    if (! in_array((string) $user['role'], $roles, true)) {
        http_response_code(403);
        render_error(
            'Not available for this account',
            'This page is for ' . implode(' or ', array_map('role_label', $roles))
            . '. You are signed in as ' . role_label((string) $user['role']) . '.'
        );
    }

    return $user;
}

function attempt_login(string $email, string $password): bool
{
    $row = demo_proc_row('sp_UserGetByEmail', [$email]);

    if ($row === null || (int) $row['is_active'] !== 1 || ! password_verify($password, (string) $row['password'])) {
        return false;
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $row['id'];
    $_SESSION['role'] = (string) $row['role'];

    try {
        demo_proc_row('sp_AuditRecordAuth', [
            (int) $row['id'],
            (string) $row['role'],
            'auth.login_succeeded',
            client_ip(),
        ]);
    } catch (PDOException) {
    }

    return true;
}

function sign_out(): void
{
    $user = current_user();

    if ($user !== null) {
        try {
            demo_proc_row('sp_AuditRecordAuth', [
                (int) $user['id'],
                (string) $user['role'],
                'auth.logout',
                client_ip(),
            ]);
        } catch (PDOException) {
        }
    }

    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $params['path'] ?? '/', '', false, true);
    }
    session_destroy();
}
