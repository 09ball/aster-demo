-- Demo data: one student, one officer and one acknowledged report.
-- Times are stored in UTC; the filing date uses university time (UTC+8).
DECLARE @now datetime = SYSUTCDATETIME();
DECLARE @year smallint = CAST(YEAR(SWITCHOFFSET(SYSDATETIMEOFFSET(), '+08:00')) AS smallint);
DECLARE @today date = CAST(SWITCHOFFSET(SYSDATETIMEOFFSET(), '+08:00') AS date);

DECLARE @student bigint;
DECLARE @officer bigint;

-- The password hash placeholder is replaced by bin/db.php when seeding.
INSERT INTO dbo.users (name, email, password, role, is_active, must_change_password, created_at, updated_at)
VALUES (N'Jordan Lee', N'student@aster.example', N'__PASSWORD_HASH__', N'student', 1, 0, @now, @now);

SET @student = CAST(SCOPE_IDENTITY() AS bigint);

INSERT INTO dbo.users (name, email, password, role, is_active, must_change_password, created_at, updated_at)
VALUES (N'Riley Chen', N'officer@aster.example', N'__PASSWORD_HASH__', N'officer', 1, 0, @now, @now);

SET @officer = CAST(SCOPE_IDENTITY() AS bigint);

-- A report submitted 30 hours ago and acknowledged 26 hours ago.
DECLARE @submitted datetime = DATEADD(hour, -30, @now);
DECLARE @received datetime = DATEADD(hour, -26, @now);

INSERT INTO dbo.reports (
    ref_year, ref_seq, channel, filing_status, reporter_user_id, submitted_at,
    incident_date, incident_place, narrative, people_involved,
    filed_on, received_at, received_by, created_at, updated_at
)
VALUES (
    @year, 1, N'portal', N'acknowledged', @student, @submitted,
    DATEADD(day, -40, @today), N'North Hall, study room 214',
    N'On the afternoon of the incident, a classmate repeatedly posted edited screenshots of our group chat in a public
student page. When I asked for them to be taken down, the posts were reuploaded with my name and course attached. I am
reporting this because the posts are still online and I no longer feel comfortable attending the laboratory sessions.',
    N'Two classmates from the same laboratory section',
    DATEADD(day, 1, CAST(@received AS date)), @received, @officer, @submitted, @now
);

DECLARE @report bigint = CAST(SCOPE_IDENTITY() AS bigint);

-- The initial submission with its signed complaint, already verified.
INSERT INTO dbo.report_submissions (
    report_id, kind, submission_token, readiness_acknowledged_at, notice_version,
    submitted_by, submitted_at, narrative, file_count, total_bytes, created_at, updated_at
)
VALUES (
    @report, N'initial', NEWID(), @submitted, N'demo-readiness-v1',
    @student, @submitted,
    N'On the afternoon of the incident, a classmate repeatedly posted edited screenshots of our group chat in a public
student page. When I asked for them to be taken down, the posts were reuploaded with my name and course attached.',
    1, 51200, @submitted, @submitted
);

DECLARE @submission bigint = CAST(SCOPE_IDENTITY() AS bigint);

INSERT INTO dbo.report_documents (
    report_id, report_submission_id, kind, uploaded_by, uploaded_at,
    storage_path, original_name, detected_mime, size_bytes, sha256, verification,
    verified_by, verified_at, created_at, updated_at
)
VALUES (
    @report, @submission, N'signed_complaint', @student, @submitted,
    CONCAT(N'reports/', CONVERT(nvarchar(20), @report), N'/seed-signed-complaint.pdf'),
    N'signed-complaint.pdf', N'application/pdf', 51200,
    CONVERT(char(64), HASHBYTES('SHA2_256', CONCAT(@report, N':', @submission, N':seed-signed')), 2),
    N'verified', @officer, @received, @submitted, @now
);

-- Audit trail for the seeded report.
INSERT INTO dbo.audit_entries (occurred_at, actor_user_id, actor_role, action, entity_type, entity_id, detail, case_file_id)
VALUES (
    @submitted, @student, N'student', N'report.submitted', N'report', @report,
    CONCAT(N'{"report_id":', @report, N',"report_submission_id":', @submission, N',"kind":"initial"}'),
    NULL
);

INSERT INTO dbo.audit_entries (occurred_at, actor_user_id, actor_role, action, entity_type, entity_id, detail, case_file_id)
VALUES (
    @received, @officer, N'officer', N'report.acknowledged', N'report', @report,
    CONCAT(N'{"report_id":', @report, N',"signed_document_id":1,"filed_on":"', CONVERT(nvarchar(10), @today, 23), N'"}'),
    NULL
);

-- Summary row read back by the seeding script.
SELECT
    (SELECT COUNT(*) FROM dbo.users) AS users,
    (SELECT COUNT(*) FROM dbo.reports) AS reports,
    (SELECT reference FROM dbo.reports WHERE id = @report) AS seeded_reference,
    @student AS student_user_id,
    @officer AS officer_user_id;
GO
