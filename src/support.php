<?php

declare(strict_types=1);

function filing_status_label(string $code): string
{
    return [
        'submitted' => 'Submitted',
        'returned' => 'Returned',
        'acknowledged' => 'Acknowledged',
    ][$code] ?? $code;
}

function filing_status_tone(string $code): string
{
    return [
        'submitted' => 'info',
        'returned' => 'danger',
        'acknowledged' => 'success',
    ][$code] ?? 'neutral';
}

function verification_label(string $code): string
{
    return [
        'pending' => 'Pending',
        'verified' => 'Verified',
        'rejected' => 'Rejected',
    ][$code] ?? $code;
}

function verification_tone(string $code): string
{
    return [
        'pending' => 'warning',
        'verified' => 'success',
        'rejected' => 'danger',
    ][$code] ?? 'neutral';
}

function activity_status_label(string $code): string
{
    return [
        'scheduled' => 'Scheduled',
        'held' => 'Held',
        'postponed' => 'Postponed',
        'cancelled' => 'Cancelled',
    ][$code] ?? $code;
}

function activity_status_tone(string $code): string
{
    return [
        'scheduled' => 'info',
        'held' => 'success',
        'postponed' => 'warning',
        'cancelled' => 'neutral',
    ][$code] ?? 'neutral';
}

function activity_kind_label(string $code): string
{
    return [
        'hearing' => 'Hearing',
        'consultation' => 'Consultation/dialogue',
        'meeting' => 'Meeting',
        'filing' => 'Filing/submission',
        'other' => 'Other',
    ][$code] ?? $code;
}

function return_reason_label(string $code): string
{
    return [
        'missing_signature' => 'Missing signature',
        'unreadable_document' => 'Unreadable document',
        'incomplete_complaint' => 'Incomplete complaint',
        'unsupported_file_format' => 'Unsupported file format',
        'password_protected_pdf' => 'Password-protected PDF',
        'missing_required_information' => 'Missing required information',
        'other' => 'Other',
    ][$code] ?? $code;
}

function case_type_label(string $code): string
{
    return [
        'academic_integrity' => 'Academic integrity',
        'campus_conduct' => 'Campus conduct',
        'harassment' => 'Harassment',
        'other' => 'Other',
    ][$code] ?? $code;
}

function case_stage_label(string $code): string
{
    return [
        'received' => 'Open',
        'closed' => 'Closed',
    ][$code] ?? ucfirst($code);
}

function case_stage_tone(string $code): string
{
    return [
        'received' => 'info',
        'closed' => 'neutral',
    ][$code] ?? 'neutral';
}

function case_outcome_label(string $code): string
{
    return [
        'upheld' => 'Upheld',
        'dismissed' => 'Dismissed',
        'resolved' => 'Resolved',
        'withdrawn' => 'Withdrawn',
    ][$code] ?? $code;
}

function case_outcome_tone(string $code): string
{
    return [
        'upheld' => 'success',
        'dismissed' => 'neutral',
        'resolved' => 'teal',
        'withdrawn' => 'warning',
    ][$code] ?? 'neutral';
}

function role_label(string $code): string
{
    return [
        'student' => 'Student',
        'officer' => 'Grievance Office',
    ][$code] ?? $code;
}

function document_kind_label(string $code): string
{
    return [
        'signed_complaint' => 'Signed complaint',
        'supporting' => 'Supporting document',
    ][$code] ?? $code;
}

function submission_kind_label(string $code): string
{
    return [
        'initial' => 'Initial submission',
        'correction' => 'Corrected attempt',
    ][$code] ?? $code;
}

function audit_action_label(string $code): string
{
    return [
        'auth.login_succeeded' => 'Signed in',
        'auth.logout' => 'Signed out',
        'report.submitted' => 'Report submitted',
        'report.resubmitted' => 'Report corrected and resubmitted',
        'report.returned' => 'Report returned',
        'report.acknowledged' => 'Report acknowledged',
        'case.opened' => 'Case opened',
        'case.closed' => 'Case closed',
        'report.linked' => 'Report linked to a case',
        'activity.recorded' => 'Activity recorded',
        'activity.corrected' => 'Activity corrected',
    ][$code] ?? $code;
}

function audit_action_tone(string $code): string
{
    return match (true) {
        str_starts_with($code, 'auth.') => 'neutral',
        $code === 'report.returned' => 'danger',
        $code === 'report.acknowledged', $code === 'report.resubmitted' => 'success',
        str_starts_with($code, 'case.'), str_starts_with($code, 'activity.') => 'brand',
        default => 'info',
    };
}

function pill(string $tone, string $label, bool $strong = false): string
{
    $allowed = ['neutral', 'info', 'success', 'warning', 'danger', 'teal', 'brand'];
    $tone = in_array($tone, $allowed, true) ? $tone : 'neutral';

    return '<span class="pill pill--' . $tone . ($strong ? ' pill--strong' : '') . '">' . e($label) . '</span>';
}
