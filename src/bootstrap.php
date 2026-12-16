<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

const DEMO_ROOT = __DIR__ . '/..';
const DEMO_TIMEZONE = 'Asia/Singapore';

function demo_password_hint(): string
{
    $value = getenv('DEMO_PASSWORD');

    return ($value === false || $value === '') ? DEMO_PASSWORD_DEFAULT : $value;
}

const FILING_STATUSES = ['submitted', 'returned', 'acknowledged'];
const CASE_TYPES = [
    'academic_integrity',
    'campus_conduct',
    'harassment',
    'other',
];
const CASE_OUTCOMES = ['upheld', 'dismissed', 'resolved', 'withdrawn'];
const ACTIVITY_KINDS = ['hearing', 'consultation', 'meeting', 'filing', 'other'];
const ACTIVITY_STATUSES = ['scheduled', 'held', 'postponed', 'cancelled'];
const RETURN_REASONS = [
    'missing_signature',
    'unreadable_document',
    'incomplete_complaint',
    'unsupported_file_format',
    'password_protected_pdf',
    'missing_required_information',
    'other',
];

final class UserError extends RuntimeException
{
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $route, array $params = []): string
{
    $query = array_merge(['r' => $route], $params);

    return 'index.php?' . http_build_query($query);
}

function redirect(string $route, array $params = []): never
{
    header('Location: ' . url($route, $params));
    exit;
}

function flash(string $tone, string $message): void
{
    $_SESSION['flash'][] = ['tone' => $tone, 'message' => $message];
}

function take_flash(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);

    return $messages;
}

function demo_now(): DateTimeImmutable
{
    return new DateTimeImmutable('now', new DateTimeZone(DEMO_TIMEZONE));
}

function demo_time(?string $value, string $format = 'j M Y, H:i'): string
{
    if ($value === null || $value === '') {
        return '—';
    }

    try {
        $moment = new DateTimeImmutable($value, new DateTimeZone('UTC'));

        return $moment->setTimezone(new DateTimeZone(DEMO_TIMEZONE))->format($format);
    } catch (Throwable) {
        return $value;
    }
}

function demo_date(?string $value): string
{
    return demo_time($value, 'j M Y');
}

function post_string(string $key, string $default = ''): string
{
    $value = $_POST[$key] ?? $default;

    return is_string($value) ? trim($value) : $default;
}

function post_int(string $key, int $default = 0): int
{
    $value = $_POST[$key] ?? null;

    return is_numeric($value) ? (int) $value : $default;
}

function client_ip(): ?string
{
    $value = $_SERVER['REMOTE_ADDR'] ?? '';

    return is_string($value) && $value !== '' ? $value : null;
}
