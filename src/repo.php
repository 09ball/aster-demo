<?php

declare(strict_types=1);

function find_report(int $reportId): ?array
{
    return demo_proc_row('sp_ReportGet', [$reportId]);
}

function find_report_detail(int $reportId): ?array
{
    return demo_proc_row('sp_ReportGetDetail', [$reportId]);
}

function reports_for_user(int $userId): array
{
    return demo_proc_rows('sp_ReportListForUser', [$userId]);
}

function officer_queue(): array
{
    return demo_proc_rows('sp_ReportListQueue', []);
}

function documents_for_report(int $reportId): array
{
    return demo_proc_rows('sp_ReportListDocuments', [$reportId]);
}

function submissions_for_report(int $reportId): array
{
    return demo_proc_rows('sp_ReportListSubmissions', [$reportId]);
}

function returns_for_report(int $reportId): array
{
    return demo_proc_rows('sp_ReportListReturns', [$reportId]);
}

function all_cases(): array
{
    return demo_proc_rows('sp_CaseList', []);
}

function find_case(int $caseId): ?array
{
    return demo_proc_row('sp_CaseGet', [$caseId]);
}

function reports_for_case(int $caseId): array
{
    return demo_proc_rows('sp_ReportListForCase', [$caseId]);
}

function activities_for_case(int $caseId): array
{
    return demo_proc_rows('sp_CaseListActivities', [$caseId]);
}

function audit_for_entity(string $entityType, int $entityId, int $limit = 50): array
{
    return demo_proc_rows('sp_AuditListForEntity', [$entityType, $entityId, $limit]);
}

function audit_for_case(int $caseId, int $limit = 50): array
{
    return demo_proc_rows('sp_AuditListForCase', [$caseId, $limit]);
}

function audit_recent(int $limit = 60): array
{
    return demo_proc_rows('sp_AuditListRecent', [$limit]);
}

function dashboard_counts(): array
{
    $row = demo_proc_row('sp_DashboardCounts', []);

    return array_map('intval', is_array($row) ? $row : []);
}
