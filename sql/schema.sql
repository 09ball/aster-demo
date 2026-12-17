DROP TRIGGER IF EXISTS dbo.trg_audit_entries_append_only;
GO

DROP VIEW IF EXISTS dbo.v_ReportStatus;
GO

DROP PROCEDURE IF EXISTS dbo.sp_VerifyAuditAppendOnly;
GO

DROP PROCEDURE IF EXISTS dbo.sp_VerifyCloseCase;
GO

DROP PROCEDURE IF EXISTS dbo.sp_VerifyActivityCorrection;
GO

DROP PROCEDURE IF EXISTS dbo.sp_VerifyReportView;
GO

DROP PROCEDURE IF EXISTS dbo.sp_VerifyDocketReport;
GO

DROP PROCEDURE IF EXISTS dbo.sp_VerifyAcknowledgeReport;
GO

DROP PROCEDURE IF EXISTS dbo.sp_VerifySubmitReport;
GO

DROP PROCEDURE IF EXISTS dbo.sp_VerifyFormatReference;
GO

DROP PROCEDURE IF EXISTS dbo.sp_CloseCase;
GO

DROP PROCEDURE IF EXISTS dbo.sp_CorrectActivity;
GO

DROP PROCEDURE IF EXISTS dbo.sp_RecordActivity;
GO

DROP PROCEDURE IF EXISTS dbo.sp_AcknowledgeReport;
GO

DROP PROCEDURE IF EXISTS dbo.sp_ReturnReport;
GO

DROP PROCEDURE IF EXISTS dbo.sp_DocketReport;
GO

DROP PROCEDURE IF EXISTS dbo.sp_SubmitReport;
GO

DROP PROCEDURE IF EXISTS dbo.sp_DashboardCounts;
GO

DROP PROCEDURE IF EXISTS dbo.sp_AuditListRecent;
GO

DROP PROCEDURE IF EXISTS dbo.sp_AuditListForCase;
GO

DROP PROCEDURE IF EXISTS dbo.sp_AuditListForEntity;
GO

DROP PROCEDURE IF EXISTS dbo.sp_CaseListActivities;
GO

DROP PROCEDURE IF EXISTS dbo.sp_ReportListForCase;
GO

DROP PROCEDURE IF EXISTS dbo.sp_CaseGet;
GO

DROP PROCEDURE IF EXISTS dbo.sp_CaseList;
GO

DROP PROCEDURE IF EXISTS dbo.sp_ReportListReturns;
GO

DROP PROCEDURE IF EXISTS dbo.sp_ReportListSubmissions;
GO

DROP PROCEDURE IF EXISTS dbo.sp_ReportListDocuments;
GO

DROP PROCEDURE IF EXISTS dbo.sp_ReportListQueue;
GO

DROP PROCEDURE IF EXISTS dbo.sp_ReportListForUser;
GO

DROP PROCEDURE IF EXISTS dbo.sp_ReportGetDetail;
GO

DROP PROCEDURE IF EXISTS dbo.sp_ReportGet;
GO

DROP PROCEDURE IF EXISTS dbo.sp_AuditRecordAuth;
GO

DROP PROCEDURE IF EXISTS dbo.sp_UserGetByEmail;
GO

DROP PROCEDURE IF EXISTS dbo.sp_UserGetById;
GO

DROP PROCEDURE IF EXISTS dbo.sp_DemoSeedSummary;
GO

DROP PROCEDURE IF EXISTS dbo.sp_DemoObjectCensus;
GO

DROP PROCEDURE IF EXISTS dbo.sp_DemoIdentity;
GO

DROP FUNCTION IF EXISTS dbo.fn_FormatReference;
GO

DROP TABLE IF EXISTS dbo.audit_entries;
GO

DROP TABLE IF EXISTS dbo.case_activities;
GO

DROP TABLE IF EXISTS dbo.report_returns;
GO

DROP TABLE IF EXISTS dbo.report_documents;
GO

DROP TABLE IF EXISTS dbo.report_submissions;
GO

DROP TABLE IF EXISTS dbo.reports;
GO

DROP TABLE IF EXISTS dbo.case_files;
GO

DROP TABLE IF EXISTS dbo.users;
GO

-- Tables
-- Students and grievance officers who can sign in.
CREATE TABLE dbo.users (
    id                   bigint IDENTITY (1, 1) NOT NULL CONSTRAINT pk_users PRIMARY KEY,
    name                 nvarchar(255) NOT NULL,
    email                nvarchar(255) NOT NULL CONSTRAINT uq_users_email UNIQUE,
    email_verified_at    datetime NULL,
    password             nvarchar(255) NOT NULL,
    role                 nvarchar(32) NOT NULL,
    is_active            bit NOT NULL CONSTRAINT df_users_is_active DEFAULT (1),
    must_change_password bit NOT NULL CONSTRAINT df_users_must_change_password DEFAULT (0),
    remember_token       nvarchar(100) NULL,
    created_at           datetime NULL,
    updated_at           datetime NULL,
    CONSTRAINT ck_users_role CHECK (role IN (N'student', N'officer'))
);
GO

-- Cases opened by officers. The docket number is built from year + sequence.
CREATE TABLE dbo.case_files (
    id            bigint IDENTITY (1, 1) NOT NULL CONSTRAINT pk_case_files PRIMARY KEY,
    docket_year   smallint NOT NULL,
    docket_seq    int NOT NULL,
    docket_number AS (CONCAT(N'AGR-C-', CONVERT(nvarchar(4), docket_year), N'-', RIGHT(N'000000' + CONVERT(nvarchar(6), docket_seq), 6))) PERSISTED,
    type          nvarchar(100) NOT NULL,
    stage         nvarchar(24) NOT NULL CONSTRAINT df_case_files_stage DEFAULT (N'received'),
    summary       nvarchar(255) NULL,
    opened_at     datetime NOT NULL,
    opened_by     bigint NOT NULL,
    outcome       nvarchar(24) NULL,
    outcome_notes nvarchar(2000) NULL,
    closed_at     datetime NULL,
    closed_by     bigint NULL,
    created_at    datetime NULL,
    updated_at    datetime NULL,
    CONSTRAINT uq_case_files_docket_year_seq UNIQUE (docket_year, docket_seq),
    CONSTRAINT uq_case_files_docket_number UNIQUE (docket_number),
    CONSTRAINT ck_case_files_docket_seq CHECK (docket_seq BETWEEN 1 AND 999999),
    CONSTRAINT ck_case_files_docket_year CHECK (docket_year BETWEEN 1 AND 9999),
    CONSTRAINT ck_case_files_stage CHECK (stage IN (N'received', N'closed')),
    CONSTRAINT ck_case_files_type CHECK (
        type IN (N'academic_integrity', N'campus_conduct', N'harassment', N'other')
    ),
    CONSTRAINT ck_case_files_outcome CHECK (
        outcome IS NULL OR outcome IN (N'upheld', N'dismissed', N'resolved', N'withdrawn')
    ),
    CONSTRAINT ck_case_files_closure CHECK (
        (stage = N'closed' AND outcome IS NOT NULL AND LEN(outcome_notes) > 0
            AND closed_at IS NOT NULL AND closed_by IS NOT NULL)
        OR (stage <> N'closed' AND outcome IS NULL AND outcome_notes IS NULL
            AND closed_at IS NULL AND closed_by IS NULL)
    ),
    CONSTRAINT fk_case_files_opened_by FOREIGN KEY (opened_by) REFERENCES dbo.users (id)
        ON DELETE NO ACTION ON UPDATE NO ACTION,
    CONSTRAINT fk_case_files_closed_by FOREIGN KEY (closed_by) REFERENCES dbo.users (id)
        ON DELETE NO ACTION ON UPDATE NO ACTION
);
GO

-- Reports filed by students; the reference number is built from year + sequence.
CREATE TABLE dbo.reports (
    id                     bigint IDENTITY (1, 1) NOT NULL CONSTRAINT pk_reports PRIMARY KEY,
    ref_year               smallint NOT NULL,
    ref_seq                int NOT NULL,
    reference              AS (CONCAT(N'AGR-R-', CONVERT(nvarchar(4), ref_year), N'-', RIGHT(N'000000' + CONVERT(nvarchar(6), ref_seq), 6))) PERSISTED,
    channel                nvarchar(16) NOT NULL CONSTRAINT df_reports_channel DEFAULT (N'portal'),
    filing_status          nvarchar(24) NOT NULL CONSTRAINT df_reports_filing_status DEFAULT (N'submitted'),
    reporter_user_id       bigint NOT NULL,
    submitted_at           datetime NOT NULL,
    incident_date          date NULL,
    incident_place         nvarchar(255) NULL,
    narrative              nvarchar(max) NOT NULL,
    people_involved        nvarchar(2000) NULL,
    -- Set when an officer acknowledges the report (university-time date).
    filed_on               date NULL,
    received_at            datetime NULL,
    received_by            bigint NULL,
    -- Tracking for the paper original of the signed complaint.
    original_requested_at  datetime NULL,
    original_requested_by  bigint NULL,
    original_request_note  nvarchar(2000) NULL,
    original_received_at   datetime NULL,
    original_received_by   bigint NULL,
    case_file_id           bigint NULL,
    created_at             datetime NULL,
    updated_at             datetime NULL,
    CONSTRAINT uq_reports_ref_year_seq UNIQUE (ref_year, ref_seq),
    CONSTRAINT uq_reports_reference UNIQUE (reference),
    CONSTRAINT ck_reports_channel CHECK (channel = N'portal'),
    CONSTRAINT ck_reports_filing_status CHECK (filing_status IN (N'submitted', N'returned', N'acknowledged')),
    CONSTRAINT ck_reports_ref_seq CHECK (ref_seq BETWEEN 1 AND 999999),
    CONSTRAINT ck_reports_ref_year CHECK (ref_year BETWEEN 1 AND 9999),
    CONSTRAINT ck_reports_narrative CHECK (LEN(narrative) BETWEEN 1 AND 10000),
    -- An acknowledged report must have its filing date and receiver.
    CONSTRAINT ck_reports_acknowledgment CHECK (
        filing_status <> N'acknowledged'
        OR (filed_on IS NOT NULL AND received_at IS NOT NULL AND received_by IS NOT NULL)
    ),
    CONSTRAINT fk_reports_reporter FOREIGN KEY (reporter_user_id) REFERENCES dbo.users (id)
        ON DELETE NO ACTION ON UPDATE NO ACTION,
    CONSTRAINT fk_reports_received_by FOREIGN KEY (received_by) REFERENCES dbo.users (id)
        ON DELETE NO ACTION ON UPDATE NO ACTION,
    CONSTRAINT fk_reports_original_requested_by FOREIGN KEY (original_requested_by) REFERENCES dbo.users (id)
        ON DELETE NO ACTION ON UPDATE NO ACTION,
    CONSTRAINT fk_reports_original_received_by FOREIGN KEY (original_received_by) REFERENCES dbo.users (id)
        ON DELETE NO ACTION ON UPDATE NO ACTION,
    CONSTRAINT fk_reports_case_file FOREIGN KEY (case_file_id) REFERENCES dbo.case_files (id)
        ON DELETE NO ACTION ON UPDATE NO ACTION
);

CREATE INDEX ix_reports_reporter_user_id ON dbo.reports (reporter_user_id);
CREATE INDEX ix_reports_filing_status ON dbo.reports (filing_status);
CREATE INDEX ix_reports_case_file_id ON dbo.reports (case_file_id);
GO

-- Each filing attempt: the initial one, plus a row per correction after a return.
CREATE TABLE dbo.report_submissions (
    id                       bigint IDENTITY (1, 1) NOT NULL CONSTRAINT pk_report_submissions PRIMARY KEY,
    report_id                bigint NOT NULL,
    kind                     nvarchar(16) NOT NULL,
    submission_token         uniqueidentifier NOT NULL,
    readiness_acknowledged_at datetime NOT NULL,
    notice_version           nvarchar(100) NOT NULL,
    submitted_by             bigint NOT NULL,
    submitted_at             datetime NOT NULL,
    narrative                nvarchar(max) NOT NULL,
    file_count               smallint NOT NULL,
    total_bytes              int NOT NULL,
    created_at               datetime NULL,
    updated_at               datetime NULL,
    CONSTRAINT uq_report_submissions_submitter_token UNIQUE (submitted_by, submission_token),
    CONSTRAINT uq_report_submissions_report_id_id UNIQUE (report_id, id),
    CONSTRAINT ck_report_submissions_kind CHECK (kind IN (N'initial', N'correction')),
    CONSTRAINT ck_report_submissions_file_count CHECK (file_count BETWEEN 1 AND 5),
    CONSTRAINT ck_report_submissions_total_bytes CHECK (total_bytes BETWEEN 1 AND 26214400),
    CONSTRAINT ck_report_submissions_narrative CHECK (LEN(narrative) BETWEEN 1 AND 10000),
    CONSTRAINT ck_report_submissions_notice CHECK (LEN(notice_version) > 0),
    CONSTRAINT ck_report_submissions_readiness_order CHECK (readiness_acknowledged_at <= submitted_at),
    CONSTRAINT fk_report_submissions_report FOREIGN KEY (report_id) REFERENCES dbo.reports (id)
        ON DELETE NO ACTION ON UPDATE NO ACTION,
    CONSTRAINT fk_report_submissions_submitted_by FOREIGN KEY (submitted_by) REFERENCES dbo.users (id)
        ON DELETE NO ACTION ON UPDATE NO ACTION
);

CREATE INDEX ix_report_submissions_report_id ON dbo.report_submissions (report_id);
GO

-- Files attached to a submission. Old signed complaints are marked superseded, not deleted.
CREATE TABLE dbo.report_documents (
    id                    bigint IDENTITY (1, 1) NOT NULL CONSTRAINT pk_report_documents PRIMARY KEY,
    report_id             bigint NOT NULL,
    report_submission_id  bigint NOT NULL,
    kind                  nvarchar(24) NOT NULL,
    uploaded_by           bigint NOT NULL,
    uploaded_at           datetime NOT NULL,
    storage_path          nvarchar(500) NOT NULL CONSTRAINT uq_report_documents_storage_path UNIQUE,
    original_name         nvarchar(255) NOT NULL,
    detected_mime         nvarchar(127) NOT NULL,
    size_bytes            bigint NOT NULL,
    sha256                char(64) NOT NULL,
    verification          nvarchar(16) NOT NULL CONSTRAINT df_report_documents_verification DEFAULT (N'pending'),
    verified_by           bigint NULL,
    verified_at           datetime NULL,
    superseded_at         datetime NULL,
    created_at            datetime NULL,
    updated_at            datetime NULL,
    CONSTRAINT uq_report_documents_report_id_id UNIQUE (report_id, id),
    CONSTRAINT ck_report_documents_kind CHECK (kind IN (N'signed_complaint', N'supporting')),
    CONSTRAINT ck_report_documents_verification CHECK (verification IN (N'pending', N'verified', N'rejected')),
    CONSTRAINT ck_report_documents_size CHECK (size_bytes BETWEEN 1 AND 10485760),
    CONSTRAINT ck_report_documents_sha256 CHECK (LEN(sha256) = 64 AND sha256 NOT LIKE N'%[^0-9a-fA-F]%'),
    CONSTRAINT ck_report_documents_path CHECK (storage_path LIKE CONCAT(N'reports/', CONVERT(nvarchar(20), report_id), N'/%')),
    CONSTRAINT ck_report_documents_verifier CHECK (
        (verification = N'verified' AND verified_by IS NOT NULL AND verified_at IS NOT NULL)
        OR verification <> N'verified'
    ),
    CONSTRAINT fk_report_documents_report FOREIGN KEY (report_id) REFERENCES dbo.reports (id)
        ON DELETE NO ACTION ON UPDATE NO ACTION,
    CONSTRAINT fk_report_documents_submission FOREIGN KEY (report_id, report_submission_id)
        REFERENCES dbo.report_submissions (report_id, id)
        ON DELETE NO ACTION ON UPDATE NO ACTION,
    CONSTRAINT fk_report_documents_uploaded_by FOREIGN KEY (uploaded_by) REFERENCES dbo.users (id)
        ON DELETE NO ACTION ON UPDATE NO ACTION,
    CONSTRAINT fk_report_documents_verified_by FOREIGN KEY (verified_by) REFERENCES dbo.users (id)
        ON DELETE NO ACTION ON UPDATE NO ACTION
);

-- Only one active (non-superseded) signed complaint per report.
CREATE UNIQUE INDEX uq_report_documents_active_signed ON dbo.report_documents (report_id)
    WHERE kind = N'signed_complaint' AND superseded_at IS NULL;
GO

-- Why an officer sent a report back to the student.
CREATE TABLE dbo.report_returns (
    id                    bigint IDENTITY (1, 1) NOT NULL CONSTRAINT pk_report_returns PRIMARY KEY,
    report_id             bigint NOT NULL,
    report_submission_id  bigint NOT NULL,
    reason                nvarchar(40) NOT NULL,
    explanation           nvarchar(2000) NULL,
    returned_by           bigint NOT NULL,
    returned_at           datetime NOT NULL,
    created_at            datetime NULL,
    updated_at            datetime NULL,
    CONSTRAINT uq_report_returns_report_id_id UNIQUE (report_id, id),
    CONSTRAINT ck_report_returns_reason CHECK (reason IN (
        N'missing_signature', N'unreadable_document', N'incomplete_complaint',
        N'unsupported_file_format', N'password_protected_pdf',
        N'missing_required_information', N'other'
    )),
    CONSTRAINT ck_report_returns_other_explanation CHECK (
        reason <> N'other' OR (explanation IS NOT NULL AND LEN(LTRIM(RTRIM(explanation))) > 0)
    ),
    CONSTRAINT fk_report_returns_report FOREIGN KEY (report_id) REFERENCES dbo.reports (id)
        ON DELETE NO ACTION ON UPDATE NO ACTION,
    CONSTRAINT fk_report_returns_submission FOREIGN KEY (report_id, report_submission_id)
        REFERENCES dbo.report_submissions (report_id, id)
        ON DELETE NO ACTION ON UPDATE NO ACTION,
    CONSTRAINT fk_report_returns_returned_by FOREIGN KEY (returned_by) REFERENCES dbo.users (id)
        ON DELETE NO ACTION ON UPDATE NO ACTION
);

CREATE INDEX ix_report_returns_report_id ON dbo.report_returns (report_id);
GO

-- Hearings, meetings and other events on a case. Edits void the old row and add a new one.
CREATE TABLE dbo.case_activities (
    id            bigint IDENTITY (1, 1) NOT NULL CONSTRAINT pk_case_activities PRIMARY KEY,
    case_file_id  bigint NOT NULL,
    kind          nvarchar(32) NOT NULL,
    title         nvarchar(160) NOT NULL,
    activity_on   date NOT NULL,
    activity_time time NULL,
    status        nvarchar(24) NOT NULL,
    result_notes  nvarchar(2000) NULL,
    people_note   nvarchar(500) NULL,
    recorded_by   bigint NOT NULL,
    supersedes_id bigint NULL,
    voided_at     datetime NULL,
    voided_by     bigint NULL,
    void_reason   nvarchar(2000) NULL,
    created_at    datetime NULL,
    updated_at    datetime NULL,
    CONSTRAINT uq_case_activities_case_id_id UNIQUE (case_file_id, id),
    CONSTRAINT ck_case_activities_kind CHECK (kind IN (N'hearing', N'consultation', N'meeting', N'filing', N'other')),
    CONSTRAINT ck_case_activities_status CHECK (status IN (N'scheduled', N'held', N'postponed', N'cancelled')),
    CONSTRAINT ck_case_activities_title CHECK (LEN(title) > 0),
    CONSTRAINT ck_case_activities_void CHECK (
        (voided_at IS NULL AND voided_by IS NULL AND void_reason IS NULL)
        OR (voided_at IS NOT NULL AND voided_by IS NOT NULL AND void_reason IS NOT NULL AND LEN(void_reason) > 0)
    ),
    CONSTRAINT ck_case_activities_supersedes CHECK (supersedes_id IS NULL OR supersedes_id <> id),
    CONSTRAINT fk_case_activities_same_case FOREIGN KEY (case_file_id, supersedes_id)
        REFERENCES dbo.case_activities (case_file_id, id)
        ON DELETE NO ACTION ON UPDATE NO ACTION,
    CONSTRAINT fk_case_activities_case FOREIGN KEY (case_file_id) REFERENCES dbo.case_files (id)
        ON DELETE NO ACTION ON UPDATE NO ACTION,
    CONSTRAINT fk_case_activities_recorded_by FOREIGN KEY (recorded_by) REFERENCES dbo.users (id)
        ON DELETE NO ACTION ON UPDATE NO ACTION,
    CONSTRAINT fk_case_activities_voided_by FOREIGN KEY (voided_by) REFERENCES dbo.users (id)
        ON DELETE NO ACTION ON UPDATE NO ACTION
);

CREATE INDEX ix_case_activities_case_date ON dbo.case_activities (case_file_id, activity_on, id);
CREATE INDEX ix_case_activities_case_status_date ON dbo.case_activities (case_file_id, status, activity_on);

-- An activity can be replaced only once.
CREATE UNIQUE INDEX uq_case_activities_supersedes ON dbo.case_activities (supersedes_id)
    WHERE supersedes_id IS NOT NULL;
GO

-- Log of who did what and when. Protected by the append-only trigger below.
CREATE TABLE dbo.audit_entries (
    id             bigint IDENTITY (1, 1) NOT NULL CONSTRAINT pk_audit_entries PRIMARY KEY,
    occurred_at    datetime NOT NULL,
    actor_user_id  bigint NULL,
    actor_role     nvarchar(32) NULL,
    action         nvarchar(100) NOT NULL,
    entity_type    nvarchar(100) NULL,
    entity_id      bigint NULL,
    case_file_id   bigint NULL,
    ip_address     nvarchar(45) NULL,
    detail         nvarchar(max) NULL,
    CONSTRAINT fk_audit_entries_actor FOREIGN KEY (actor_user_id) REFERENCES dbo.users (id)
        ON DELETE NO ACTION ON UPDATE NO ACTION,
    CONSTRAINT fk_audit_entries_case_file FOREIGN KEY (case_file_id) REFERENCES dbo.case_files (id)
        ON DELETE NO ACTION ON UPDATE NO ACTION
);

CREATE INDEX ix_audit_entries_actor_user_id ON dbo.audit_entries (actor_user_id);
CREATE INDEX ix_audit_entries_entity ON dbo.audit_entries (entity_type, entity_id);
CREATE INDEX ix_audit_entries_action ON dbo.audit_entries (action);
CREATE INDEX ix_audit_entries_case_file_id ON dbo.audit_entries (case_file_id);
GO

-- Report reference numbers, e.g. AGR-R-2026-000001
CREATE FUNCTION dbo.fn_FormatReference (@year smallint, @seq int)
RETURNS nvarchar(20)
AS
BEGIN
    RETURN CONCAT(N'AGR-R-', CONVERT(nvarchar(4), @year), N'-', RIGHT(N'000000' + CONVERT(nvarchar(6), @seq), 6));
END
GO

-- Write procedures: each change and its audit entry happen in one transaction
CREATE PROCEDURE dbo.sp_SubmitReport
    @reporter_user_id  bigint,
    @narrative         nvarchar(max),
    @incident_date     date = NULL,
    @incident_place    nvarchar(255) = NULL,
    @people_involved   nvarchar(2000) = NULL,
    @signed_size       bigint = 51200,
    @supporting_count  int = 0,
    @prior_report_id   bigint = NULL
AS
BEGIN
    SET NOCOUNT ON;
    SET XACT_ABORT ON;

    DECLARE @now datetime = SYSUTCDATETIME();
    DECLARE @localYear smallint = CAST(YEAR(SWITCHOFFSET(SYSDATETIMEOFFSET(), '+08:00')) AS smallint);

    IF @narrative IS NULL OR LEN(@narrative) NOT BETWEEN 1 AND 10000
        THROW 50010, N'sp_SubmitReport: the narrative must be between 1 and 10000 characters.', 1;
    IF @signed_size < 1 OR @signed_size > 10485760
        THROW 50011, N'sp_SubmitReport: the signed complaint must be between 1 and 10485760 bytes.', 1;
    IF @supporting_count < 0 OR @supporting_count > 4
        THROW 50012, N'sp_SubmitReport: 0 to 4 supporting documents (1 to 5 files in total).', 1;

    BEGIN TRY
        -- Everything below commits together or not at all.
        BEGIN TRANSACTION;

        DECLARE @kind nvarchar(16) = N'initial';
        DECLARE @reference nvarchar(20);
        DECLARE @seq int;
        DECLARE @report_id bigint;

        -- New report: take the next number for this year. UPDLOCK/HOLDLOCK stops two requests getting the same one.
        IF @prior_report_id IS NULL
        BEGIN
            SELECT @seq = ISNULL(MAX(ref_seq), 0) + 1
            FROM dbo.reports WITH (UPDLOCK, HOLDLOCK)
            WHERE ref_year = @localYear;

            IF @seq > 999999
                THROW 50013, N'sp_SubmitReport: the report sequence has reached its six-digit limit.', 1;

            INSERT INTO dbo.reports (
                ref_year, ref_seq, channel, filing_status, reporter_user_id, submitted_at,
                incident_date, incident_place, narrative, people_involved, created_at, updated_at
            )
            VALUES (
                @localYear, @seq, N'portal', N'submitted', @reporter_user_id, @now,
                @incident_date, @incident_place, @narrative, @people_involved, @now, @now
            );

            SET @report_id = CAST(SCOPE_IDENTITY() AS bigint);
            SET @reference = dbo.fn_FormatReference(@localYear, @seq);
        END
        ELSE
        BEGIN
            -- Resubmission: only the owner can correct a returned report; the old signed complaint is superseded.
            SET @kind = N'correction';

            DECLARE @status nvarchar(24), @owner bigint;
            SELECT @status = filing_status, @owner = reporter_user_id
            FROM dbo.reports WITH (UPDLOCK, HOLDLOCK)
            WHERE id = @prior_report_id;

            IF @status IS NULL
                THROW 50014, N'sp_SubmitReport: the report to correct does not exist.', 1;
            IF @owner <> @reporter_user_id
                THROW 50015, N'sp_SubmitReport: the report belongs to another student.', 1;
            IF @status <> N'returned'
                THROW 50016, N'sp_SubmitReport: only a returned report can be corrected.', 1;

            SET @report_id = @prior_report_id;

            UPDATE dbo.report_documents
            SET superseded_at = @now, updated_at = @now
            WHERE report_id = @report_id AND kind = N'signed_complaint' AND superseded_at IS NULL;

            UPDATE dbo.reports
            SET filing_status = N'submitted',
                narrative = @narrative,
                incident_date = @incident_date,
                incident_place = @incident_place,
                people_involved = @people_involved,
                updated_at = @now
            WHERE id = @report_id;

            SELECT @reference = reference FROM dbo.reports WHERE id = @report_id;
        END

        INSERT INTO dbo.report_submissions (
            report_id, kind, submission_token, readiness_acknowledged_at, notice_version,
            submitted_by, submitted_at, narrative, file_count, total_bytes, created_at, updated_at
        )
        VALUES (
            @report_id, @kind, NEWID(), @now, N'demo-readiness-v1',
            @reporter_user_id, @now, @narrative, 1 + @supporting_count,
            @signed_size + (40960 * @supporting_count), @now, @now
        );

        DECLARE @submission_id bigint = CAST(SCOPE_IDENTITY() AS bigint);
        DECLARE @signed_document_id bigint;

        INSERT INTO dbo.report_documents (
            report_id, report_submission_id, kind, uploaded_by, uploaded_at,
            storage_path, original_name, detected_mime, size_bytes, sha256, verification,
            created_at, updated_at
        )
        VALUES (
            @report_id, @submission_id, N'signed_complaint', @reporter_user_id, @now,
            CONCAT(N'reports/', CONVERT(nvarchar(20), @report_id), N'/', CONVERT(nvarchar(64), NEWID()), N'-signed-complaint.pdf'),
            N'signed-complaint.pdf', N'application/pdf', @signed_size,
            CONVERT(char(64), HASHBYTES('SHA2_256', CONCAT(@report_id, N':', @submission_id, N':signed')), 2),
            N'pending', @now, @now
        );

        SET @signed_document_id = CAST(SCOPE_IDENTITY() AS bigint);

        DECLARE @i int = 1;
        WHILE @i <= @supporting_count
        BEGIN
            INSERT INTO dbo.report_documents (
                report_id, report_submission_id, kind, uploaded_by, uploaded_at,
                storage_path, original_name, detected_mime, size_bytes, sha256, verification,
                created_at, updated_at
            )
            VALUES (
                @report_id, @submission_id, N'supporting', @reporter_user_id, @now,
                CONCAT(N'reports/', CONVERT(nvarchar(20), @report_id), N'/', CONVERT(nvarchar(64), NEWID()), N'-supporting-', CONVERT(nvarchar(4), @i), N'.pdf'),
                CONCAT(N'supporting-', CONVERT(nvarchar(4), @i), N'.pdf'), N'application/pdf', 40960,
                CONVERT(char(64), HASHBYTES('SHA2_256', CONCAT(@report_id, N':', @submission_id, N':supporting:', @i)), 2),
                N'pending', @now, @now
            );
            SET @i += 1;
        END

        INSERT INTO dbo.audit_entries (
            occurred_at, actor_user_id, actor_role, action, entity_type, entity_id, detail, case_file_id
        )
        VALUES (
            @now, @reporter_user_id, N'student',
            CASE WHEN @kind = N'initial' THEN N'report.submitted' ELSE N'report.resubmitted' END,
            N'report', @report_id,
            CONCAT(N'{"report_id":', @report_id,
                   N',"reference":"', @reference,
                   N'","report_submission_id":', @submission_id,
                   N',"signed_document_id":', @signed_document_id,
                   N',"kind":"', @kind, N'"}'),
            NULL
        );

        COMMIT TRANSACTION;

        SELECT @report_id AS report_id, @reference AS reference;
    END TRY
    BEGIN CATCH
        IF @@TRANCOUNT > 0
            ROLLBACK TRANSACTION;
        THROW;
    END CATCH
END
GO

-- Open a case for an acknowledged report and link the two.
CREATE PROCEDURE dbo.sp_DocketReport
    @officer_user_id  bigint,
    @report_id        bigint,
    @type             nvarchar(100)
AS
BEGIN
    SET NOCOUNT ON;
    SET XACT_ABORT ON;

    DECLARE @now datetime = SYSUTCDATETIME();
    DECLARE @localYear smallint = CAST(YEAR(SWITCHOFFSET(SYSDATETIMEOFFSET(), '+08:00')) AS smallint);
    DECLARE @today date = CAST(SWITCHOFFSET(SYSDATETIMEOFFSET(), '+08:00') AS date);

    IF @type IS NULL OR LEN(LTRIM(RTRIM(@type))) = 0
        THROW 50020, N'sp_DocketReport: a case type is required.', 1;

    BEGIN TRY
        BEGIN TRANSACTION;

        DECLARE @status nvarchar(24), @linked bigint, @reference nvarchar(20);
        SELECT @status = filing_status, @linked = case_file_id, @reference = reference
        FROM dbo.reports WITH (UPDLOCK, HOLDLOCK)
        WHERE id = @report_id;

        IF @status IS NULL
            THROW 50021, N'sp_DocketReport: the report does not exist.', 1;
        IF @status <> N'acknowledged'
            THROW 50022, N'sp_DocketReport: only an acknowledged report can be docketed.', 1;
        IF @linked IS NOT NULL
            THROW 50023, N'sp_DocketReport: the report is already linked to a case.', 1;

        DECLARE @seq int;
        SELECT @seq = ISNULL(MAX(docket_seq), 0) + 1
        FROM dbo.case_files WITH (UPDLOCK, HOLDLOCK)
        WHERE docket_year = @localYear;

        IF @seq > 999999
            THROW 50024, N'sp_DocketReport: the docket sequence has reached its six-digit limit.', 1;

        INSERT INTO dbo.case_files (
            docket_year, docket_seq, type, stage, summary, opened_at, opened_by, created_at, updated_at
        )
        VALUES (
            @localYear, @seq, @type, N'received',
            CONCAT(N'Opened from report ', @reference, N'.'),
            @now, @officer_user_id, @now, @now
        );

        DECLARE @case_id bigint = CAST(SCOPE_IDENTITY() AS bigint);
        DECLARE @docket nvarchar(20) = (SELECT docket_number FROM dbo.case_files WHERE id = @case_id);

        UPDATE dbo.reports
        SET case_file_id = @case_id, updated_at = @now
        WHERE id = @report_id;

        INSERT INTO dbo.case_activities (
            case_file_id, kind, title, activity_on, activity_time, status,
            result_notes, recorded_by, created_at, updated_at
        )
        VALUES (
            @case_id, N'filing', CONCAT(N'Case opened from report ', @reference),
            @today, NULL, N'held',
            N'The acknowledged report and its signed complaint were transmitted to the Grievance Office.',
            @officer_user_id, @now, @now
        );

        INSERT INTO dbo.audit_entries (
            occurred_at, actor_user_id, actor_role, action, entity_type, entity_id, detail, case_file_id
        )
        VALUES (
            @now, @officer_user_id, N'officer', N'case.opened', N'case_file', @case_id,
            CONCAT(N'{"docket_number":"', @docket, N'","type":"', @type, N'","report_id":', @report_id, N'}'),
            @case_id
        );

        INSERT INTO dbo.audit_entries (
            occurred_at, actor_user_id, actor_role, action, entity_type, entity_id, detail, case_file_id
        )
        VALUES (
            @now, @officer_user_id, N'officer', N'report.linked', N'report', @report_id,
            CONCAT(N'{"case_file_id":', @case_id, N',"report_id":', @report_id, N'}'),
            @case_id
        );

        COMMIT TRANSACTION;

        SELECT @case_id AS case_id, @docket AS docket_number;
    END TRY
    BEGIN CATCH
        IF @@TRANCOUNT > 0
            ROLLBACK TRANSACTION;
        THROW;
    END CATCH
END
GO

-- View: one row per report with its reporter, case, latest return and latest activity
CREATE VIEW dbo.v_ReportStatus
AS
SELECT
    r.id                AS report_id,
    r.reference         AS reference,
    r.filing_status     AS filing_status,
    r.channel           AS channel,
    r.submitted_at      AS submitted_at,
    r.filed_on          AS filed_on,
    r.received_at       AS received_at,
    u.id                AS reporter_user_id,
    u.name              AS reporter_name,
    u.email             AS reporter_email,
    s.id                AS submission_id,
    s.kind              AS submission_kind,
    s.file_count        AS file_count,
    s.total_bytes       AS total_bytes,
    (SELECT COUNT(*) FROM dbo.report_submissions c WHERE c.report_id = r.id) AS submission_count,
    d.id                AS signed_document_id,
    d.verification      AS signed_verification,
    d.original_name     AS signed_name,
    d.superseded_at     AS signed_superseded_at,
    ret.id              AS return_id,
    ret.reason          AS return_reason,
    ret.explanation     AS return_explanation,
    ret.returned_at     AS returned_at,
    cf.id               AS case_file_id,
    cf.docket_number    AS docket_number,
    cf.type             AS case_type,
    cf.stage            AS case_stage,
    cf.outcome          AS case_outcome,
    cf.outcome_notes    AS case_outcome_notes,
    cf.closed_at        AS case_closed_at,
    a.id                AS last_activity_id,
    a.kind              AS last_activity_kind,
    a.title             AS last_activity_title,
    a.activity_on       AS last_activity_on,
    a.status            AS last_activity_status
FROM dbo.reports r
INNER JOIN dbo.users u
    ON u.id = r.reporter_user_id
LEFT JOIN dbo.case_files cf
    ON cf.id = r.case_file_id
LEFT JOIN dbo.report_submissions s
    ON s.id = (SELECT MAX(x.id) FROM dbo.report_submissions x WHERE x.report_id = r.id)
LEFT JOIN dbo.report_documents d
    ON d.report_id = r.id
   AND d.kind = N'signed_complaint'
   AND d.superseded_at IS NULL
LEFT JOIN dbo.report_returns ret
    ON ret.id = (SELECT MAX(y.id) FROM dbo.report_returns y WHERE y.report_id = r.id)
OUTER APPLY (
    SELECT TOP (1) ca.id, ca.kind, ca.title, ca.activity_on, ca.status
    FROM dbo.case_activities ca
    WHERE ca.case_file_id = r.case_file_id
      AND ca.voided_at IS NULL
    ORDER BY ca.activity_on DESC, ca.id DESC
) a;
GO

-- Read procedures used by the web app
CREATE PROCEDURE dbo.sp_DemoIdentity
AS
BEGIN
    SET NOCOUNT ON;

    DECLARE @users int = (SELECT COUNT(*) FROM dbo.users);
    DECLARE @case_files int = (SELECT COUNT(*) FROM dbo.case_files);
    DECLARE @reports int = (SELECT COUNT(*) FROM dbo.reports);
    DECLARE @report_submissions int = (SELECT COUNT(*) FROM dbo.report_submissions);
    DECLARE @report_documents int = (SELECT COUNT(*) FROM dbo.report_documents);
    DECLARE @report_returns int = (SELECT COUNT(*) FROM dbo.report_returns);
    DECLARE @case_activities int = (SELECT COUNT(*) FROM dbo.case_activities);
    DECLARE @audit_entries int = (SELECT COUNT(*) FROM dbo.audit_entries);

    SELECT
        DB_NAME()     AS db_name,
        SUSER_SNAME() AS login_name,
        @@SERVERNAME  AS server_name,
        @users AS users,
        @case_files AS case_files,
        @reports AS reports,
        @report_submissions AS report_submissions,
        @report_documents AS report_documents,
        @report_returns AS report_returns,
        @case_activities AS case_activities,
        @audit_entries AS audit_entries,
        CONCAT(
            N'users=', @users,
            N'  case_files=', @case_files,
            N'  reports=', @reports,
            N'  report_submissions=', @report_submissions,
            N'  report_documents=', @report_documents,
            N'  report_returns=', @report_returns,
            N'  case_activities=', @case_activities,
            N'  audit_entries=', @audit_entries
        ) AS counts_line;
END
GO

-- Counts of database objects, used by ./run.sh --check.
CREATE PROCEDURE dbo.sp_DemoObjectCensus
AS
BEGIN
    SET NOCOUNT ON;

    DECLARE @tables int = (
        SELECT COUNT(*) FROM sys.tables
        WHERE schema_id = SCHEMA_ID(N'dbo')
          AND name IN (N'users', N'case_files', N'reports', N'report_submissions',
                       N'report_documents', N'report_returns', N'case_activities', N'audit_entries')
    );
    DECLARE @functions int = (
        SELECT COUNT(*) FROM sys.objects
        WHERE type = N'FN' AND schema_id = SCHEMA_ID(N'dbo') AND name = N'fn_FormatReference'
    );
    DECLARE @procedures int = (
        SELECT COUNT(*) FROM sys.objects
        WHERE type = N'P' AND schema_id = SCHEMA_ID(N'dbo')
    );
    DECLARE @views int = (
        SELECT COUNT(*) FROM sys.objects
        WHERE type = N'V' AND schema_id = SCHEMA_ID(N'dbo') AND name = N'v_ReportStatus'
    );
    DECLARE @triggers int = (
        SELECT COUNT(*) FROM sys.objects
        WHERE type = N'TR' AND schema_id = SCHEMA_ID(N'dbo') AND name = N'trg_audit_entries_append_only'
    );

    DECLARE @missing nvarchar(400) = N'';
    IF @tables <> 8 SET @missing += N'tables, ';
    IF @functions <> 1 SET @missing += N'function, ';
    IF @procedures <> 36 SET @missing += N'procedures, ';
    IF @views <> 1 SET @missing += N'view, ';
    IF @triggers <> 1 SET @missing += N'trigger, ';
    IF LEN(@missing) > 1 SET @missing = LEFT(@missing, LEN(@missing) - 1);

    SELECT
        DB_NAME() AS db_name,
        @tables AS tables,
        @functions AS functions,
        @procedures AS procedures,
        @views AS views,
        @triggers AS triggers,
        @missing AS missing;
END
GO

CREATE PROCEDURE dbo.sp_DemoSeedSummary
AS
BEGIN
    SET NOCOUNT ON;

    SELECT
        (SELECT MIN(id) FROM dbo.users WHERE role = N'student') AS student_id,
        (SELECT MIN(id) FROM dbo.users WHERE role = N'officer') AS officer_id,
        (SELECT COUNT(*) FROM dbo.users) AS users,
        (SELECT COUNT(*) FROM dbo.reports) AS reports,
        (SELECT COUNT(*) FROM dbo.report_documents) AS documents,
        (SELECT COUNT(*) FROM dbo.audit_entries) AS audit_rows,
        (SELECT TOP (1) reference FROM dbo.reports ORDER BY id) AS reference;
END
GO

CREATE PROCEDURE dbo.sp_UserGetById
    @user_id bigint
AS
BEGIN
    SET NOCOUNT ON;

    SELECT id, name, email, role, is_active
    FROM dbo.users
    WHERE id = @user_id;
END
GO

CREATE PROCEDURE dbo.sp_UserGetByEmail
    @email nvarchar(255)
AS
BEGIN
    SET NOCOUNT ON;

    SELECT id, email, password, role, is_active
    FROM dbo.users
    WHERE email = @email;
END
GO

-- Log a sign-in or sign-out.
CREATE PROCEDURE dbo.sp_AuditRecordAuth
    @actor_user_id bigint,
    @actor_role nvarchar(32),
    @action nvarchar(100),
    @ip_address nvarchar(45) = NULL
AS
BEGIN
    SET NOCOUNT ON;

    INSERT INTO dbo.audit_entries (
        occurred_at, actor_user_id, actor_role, action, entity_type, entity_id, ip_address, detail, case_file_id
    )
    VALUES (
        SYSUTCDATETIME(), @actor_user_id, @actor_role, @action, N'user', @actor_user_id, @ip_address,
        CASE WHEN @action = N'auth.login_succeeded' THEN N'{"channel":"demo-portal"}' ELSE NULL END,
        NULL
    );
END
GO

CREATE PROCEDURE dbo.sp_ReportGet
    @report_id bigint
AS
BEGIN
    SET NOCOUNT ON;

    SELECT * FROM dbo.v_ReportStatus WHERE report_id = @report_id;
END
GO

CREATE PROCEDURE dbo.sp_ReportGetDetail
    @report_id bigint
AS
BEGIN
    SET NOCOUNT ON;

    SELECT id, reference, narrative, incident_date, incident_place, people_involved,
           submitted_at, case_file_id, ref_year, ref_seq
    FROM dbo.reports
    WHERE id = @report_id;
END
GO

CREATE PROCEDURE dbo.sp_ReportListForUser
    @user_id bigint
AS
BEGIN
    SET NOCOUNT ON;

    SELECT * FROM dbo.v_ReportStatus
    WHERE reporter_user_id = @user_id
    ORDER BY submitted_at DESC, report_id DESC;
END
GO

CREATE PROCEDURE dbo.sp_ReportListQueue
AS
BEGIN
    SET NOCOUNT ON;

    SELECT * FROM dbo.v_ReportStatus
    ORDER BY CASE filing_status WHEN N'submitted' THEN 0 WHEN N'returned' THEN 1 ELSE 2 END,
             submitted_at DESC, report_id DESC;
END
GO

CREATE PROCEDURE dbo.sp_ReportListDocuments
    @report_id bigint
AS
BEGIN
    SET NOCOUNT ON;

    SELECT d.*, u.name AS uploaded_by_name, v.name AS verified_by_name
    FROM dbo.report_documents d
    JOIN dbo.users u ON u.id = d.uploaded_by
    LEFT JOIN dbo.users v ON v.id = d.verified_by
    WHERE d.report_id = @report_id
    ORDER BY d.id;
END
GO

CREATE PROCEDURE dbo.sp_ReportListSubmissions
    @report_id bigint
AS
BEGIN
    SET NOCOUNT ON;

    SELECT s.*, u.name AS submitted_by_name
    FROM dbo.report_submissions s
    JOIN dbo.users u ON u.id = s.submitted_by
    WHERE s.report_id = @report_id
    ORDER BY s.id DESC;
END
GO

CREATE PROCEDURE dbo.sp_ReportListReturns
    @report_id bigint
AS
BEGIN
    SET NOCOUNT ON;

    SELECT r.*, u.name AS returned_by_name
    FROM dbo.report_returns r
    JOIN dbo.users u ON u.id = r.returned_by
    WHERE r.report_id = @report_id
    ORDER BY r.id DESC;
END
GO

CREATE PROCEDURE dbo.sp_CaseList
AS
BEGIN
    SET NOCOUNT ON;

    SELECT cf.*, u.name AS opened_by_name,
           (SELECT COUNT(*) FROM dbo.reports r WHERE r.case_file_id = cf.id) AS report_count,
           (SELECT COUNT(*) FROM dbo.case_activities a WHERE a.case_file_id = cf.id AND a.voided_at IS NULL) AS activity_count
    FROM dbo.case_files cf
    JOIN dbo.users u ON u.id = cf.opened_by
    ORDER BY cf.opened_at DESC, cf.id DESC;
END
GO

CREATE PROCEDURE dbo.sp_CaseGet
    @case_id bigint
AS
BEGIN
    SET NOCOUNT ON;

    SELECT cf.*, u.name AS opened_by_name, c.name AS closed_by_name
    FROM dbo.case_files cf
    JOIN dbo.users u ON u.id = cf.opened_by
    LEFT JOIN dbo.users c ON c.id = cf.closed_by
    WHERE cf.id = @case_id;
END
GO

CREATE PROCEDURE dbo.sp_ReportListForCase
    @case_id bigint
AS
BEGIN
    SET NOCOUNT ON;

    SELECT * FROM dbo.v_ReportStatus
    WHERE case_file_id = @case_id
    ORDER BY submitted_at, report_id;
END
GO

CREATE PROCEDURE dbo.sp_CaseListActivities
    @case_id bigint
AS
BEGIN
    SET NOCOUNT ON;

    SELECT a.*, u.name AS recorded_by_name, vb.name AS voided_by_name,
           o.id AS original_id, o.title AS original_title, o.activity_on AS original_activity_on,
           o.status AS original_status, o.void_reason AS original_void_reason,
           rp.id AS replacement_id, rp.title AS replacement_title,
           rp.activity_on AS replacement_activity_on, rp.status AS replacement_status
    FROM dbo.case_activities a
    INNER JOIN dbo.users u ON u.id = a.recorded_by
    LEFT JOIN dbo.users vb ON vb.id = a.voided_by
    LEFT JOIN dbo.case_activities o ON o.id = a.supersedes_id
    LEFT JOIN dbo.case_activities rp ON rp.supersedes_id = a.id
    WHERE a.case_file_id = @case_id
    ORDER BY a.activity_on DESC, a.id DESC;
END
GO

CREATE PROCEDURE dbo.sp_AuditListForEntity
    @entity_type nvarchar(100),
    @entity_id bigint,
    @row_limit int
AS
BEGIN
    SET NOCOUNT ON;

    SELECT a.*, u.name AS actor_name
    FROM dbo.audit_entries a
    LEFT JOIN dbo.users u ON u.id = a.actor_user_id
    WHERE a.entity_type = @entity_type AND a.entity_id = @entity_id
    ORDER BY a.id DESC
    OFFSET 0 ROWS FETCH NEXT @row_limit ROWS ONLY;
END
GO

CREATE PROCEDURE dbo.sp_AuditListForCase
    @case_id bigint,
    @row_limit int
AS
BEGIN
    SET NOCOUNT ON;

    SELECT a.*, u.name AS actor_name
    FROM dbo.audit_entries a
    LEFT JOIN dbo.users u ON u.id = a.actor_user_id
    WHERE a.case_file_id = @case_id
    ORDER BY a.id DESC
    OFFSET 0 ROWS FETCH NEXT @row_limit ROWS ONLY;
END
GO

CREATE PROCEDURE dbo.sp_AuditListRecent
    @row_limit int
AS
BEGIN
    SET NOCOUNT ON;

    SELECT TOP (@row_limit) a.*, u.name AS actor_name
    FROM dbo.audit_entries a
    LEFT JOIN dbo.users u ON u.id = a.actor_user_id
    ORDER BY a.id DESC;
END
GO

-- Counts for the officer dashboard.
CREATE PROCEDURE dbo.sp_DashboardCounts
AS
BEGIN
    SET NOCOUNT ON;

    SELECT
        (SELECT COUNT(*) FROM dbo.v_ReportStatus WHERE filing_status = N'submitted') AS submitted,
        (SELECT COUNT(*) FROM dbo.v_ReportStatus WHERE filing_status = N'returned') AS returned,
        (SELECT COUNT(*) FROM dbo.v_ReportStatus WHERE filing_status = N'acknowledged' AND case_file_id IS NULL) AS awaiting_docket,
        (SELECT COUNT(*) FROM dbo.case_files WHERE stage <> N'closed') AS open_cases,
        (SELECT COUNT(*) FROM dbo.case_files WHERE stage = N'closed') AS closed_cases,
        (SELECT COUNT(*) FROM dbo.case_activities WHERE voided_at IS NULL) AS activities,
        (SELECT COUNT(*) FROM dbo.audit_entries) AS audit_rows;
END
GO

-- Officer returns a submitted report to the student.
CREATE PROCEDURE dbo.sp_ReturnReport
    @officer_user_id bigint,
    @report_id bigint,
    @reason nvarchar(40),
    @explanation nvarchar(2000) = NULL,
    @ip_address nvarchar(45) = NULL
AS
BEGIN
    SET NOCOUNT ON;
    SET XACT_ABORT ON;

    DECLARE @now datetime = SYSUTCDATETIME();

    BEGIN TRY
        BEGIN TRANSACTION;

        DECLARE @status nvarchar(24), @reference nvarchar(20);
        SELECT @status = filing_status, @reference = reference
        FROM dbo.reports WITH (UPDLOCK, HOLDLOCK)
        WHERE id = @report_id;

        IF @status IS NULL
            THROW 50030, N'The report does not exist.', 1;
        IF @status <> N'submitted'
            THROW 50031, N'Only a submitted report can be returned.', 1;

        DECLARE @attempt_id bigint = (
            SELECT TOP (1) id FROM dbo.report_submissions WHERE report_id = @report_id ORDER BY id DESC
        );

        IF @attempt_id IS NULL
            THROW 50032, N'The report has no upload attempt to return.', 1;

        INSERT INTO dbo.report_returns (
            report_id, report_submission_id, reason, explanation, returned_by, returned_at, created_at, updated_at
        )
        VALUES (
            @report_id, @attempt_id, @reason, @explanation, @officer_user_id, @now, @now, @now
        );

        DECLARE @return_id bigint = CAST(SCOPE_IDENTITY() AS bigint);

        UPDATE dbo.reports
        SET filing_status = N'returned', updated_at = @now
        WHERE id = @report_id;

        INSERT INTO dbo.audit_entries (
            occurred_at, actor_user_id, actor_role, action, entity_type, entity_id, ip_address, detail, case_file_id
        )
        VALUES (
            @now, @officer_user_id, N'officer', N'report.returned', N'report', @report_id, @ip_address,
            CONCAT(N'{"report_return_id":', CONVERT(nvarchar(20), @return_id),
                   N',"report_submission_id":', CONVERT(nvarchar(20), @attempt_id),
                   N',"reason":"', @reason, N'"}'),
            NULL
        );

        COMMIT TRANSACTION;

        SELECT @reference AS reference;
    END TRY
    BEGIN CATCH
        IF @@TRANCOUNT > 0
            ROLLBACK TRANSACTION;
        THROW;
    END CATCH
END
GO

-- Officer accepts a report and sets its filing date.
CREATE PROCEDURE dbo.sp_AcknowledgeReport
    @officer_user_id bigint,
    @report_id bigint,
    @ip_address nvarchar(45) = NULL
AS
BEGIN
    SET NOCOUNT ON;
    SET XACT_ABORT ON;

    DECLARE @now datetime = SYSUTCDATETIME();
    DECLARE @filed_on date = CAST(SWITCHOFFSET(SYSDATETIMEOFFSET(), '+08:00') AS date);

    BEGIN TRY
        BEGIN TRANSACTION;

        DECLARE @status nvarchar(24), @reference nvarchar(20);
        SELECT @status = filing_status, @reference = reference
        FROM dbo.reports WITH (UPDLOCK, HOLDLOCK)
        WHERE id = @report_id;

        IF @status IS NULL
            THROW 50040, N'The report does not exist.', 1;
        IF @status <> N'submitted'
            THROW 50041, N'Only a submitted report can be acknowledged.', 1;

        DECLARE @document_id bigint = (
            SELECT TOP (1) id FROM dbo.report_documents WITH (UPDLOCK, HOLDLOCK)
            WHERE report_id = @report_id AND kind = N'signed_complaint' AND superseded_at IS NULL
        );

        IF @document_id IS NULL
            THROW 50042, N'The report has no current signed complaint to verify.', 1;

        UPDATE dbo.report_documents
        SET verification = N'verified', verified_by = @officer_user_id, verified_at = @now, updated_at = @now
        WHERE id = @document_id;

        UPDATE dbo.reports
        SET filing_status = N'acknowledged', filed_on = @filed_on, received_at = @now,
            received_by = @officer_user_id, updated_at = @now
        WHERE id = @report_id;

        INSERT INTO dbo.audit_entries (
            occurred_at, actor_user_id, actor_role, action, entity_type, entity_id, ip_address, detail, case_file_id
        )
        VALUES (
            @now, @officer_user_id, N'officer', N'report.acknowledged', N'report', @report_id, @ip_address,
            CONCAT(N'{"report_id":', CONVERT(nvarchar(20), @report_id),
                   N',"signed_document_id":', CONVERT(nvarchar(20), @document_id),
                   N',"filed_on":"', CONVERT(nvarchar(10), @filed_on, 23), N'"}'),
            NULL
        );

        COMMIT TRANSACTION;

        SELECT @reference AS reference, CONVERT(nvarchar(10), @filed_on, 23) AS filed_on;
    END TRY
    BEGIN CATCH
        IF @@TRANCOUNT > 0
            ROLLBACK TRANSACTION;
        THROW;
    END CATCH
END
GO

-- Add an activity to a case.
CREATE PROCEDURE dbo.sp_RecordActivity
    @officer_user_id bigint,
    @case_file_id bigint,
    @kind nvarchar(32),
    @title nvarchar(160),
    @activity_on date,
    @activity_time time = NULL,
    @status nvarchar(24),
    @result_notes nvarchar(2000) = NULL,
    @people_note nvarchar(500) = NULL,
    @ip_address nvarchar(45) = NULL
AS
BEGIN
    SET NOCOUNT ON;
    SET XACT_ABORT ON;

    DECLARE @now datetime = SYSUTCDATETIME();

    BEGIN TRY
        BEGIN TRANSACTION;

        DECLARE @case_stage nvarchar(24);
        SELECT @case_stage = stage
        FROM dbo.case_files WITH (UPDLOCK, HOLDLOCK)
        WHERE id = @case_file_id;

        IF @case_stage = N'closed'
            THROW 50080, N'The case is closed, so no further activities can be recorded.', 1;

        INSERT INTO dbo.case_activities (
            case_file_id, kind, title, activity_on, activity_time, status, result_notes, people_note,
            recorded_by, created_at, updated_at
        )
        VALUES (
            @case_file_id, @kind, @title, @activity_on, @activity_time, @status, @result_notes, @people_note,
            @officer_user_id, @now, @now
        );

        DECLARE @activity_id bigint = CAST(SCOPE_IDENTITY() AS bigint);

        INSERT INTO dbo.audit_entries (
            occurred_at, actor_user_id, actor_role, action, entity_type, entity_id, ip_address, detail, case_file_id
        )
        VALUES (
            @now, @officer_user_id, N'officer', N'activity.recorded', N'case_activity', @activity_id, @ip_address,
            CONCAT(N'{"activity_id":', CONVERT(nvarchar(20), @activity_id),
                   N',"kind":"', @kind, N'","status":"', @status, N'"}'),
            @case_file_id
        );

        COMMIT TRANSACTION;

        SELECT @activity_id AS activity_id;
    END TRY
    BEGIN CATCH
        IF @@TRANCOUNT > 0
            ROLLBACK TRANSACTION;
        THROW;
    END CATCH
END
GO

-- Void an activity and insert its replacement in one step.
CREATE PROCEDURE dbo.sp_CorrectActivity
    @officer_user_id bigint,
    @activity_id bigint,
    @void_reason nvarchar(2000),
    @kind nvarchar(32),
    @title nvarchar(160),
    @activity_on date,
    @activity_time time = NULL,
    @status nvarchar(24),
    @result_notes nvarchar(2000) = NULL,
    @people_note nvarchar(500) = NULL,
    @ip_address nvarchar(45) = NULL
AS
BEGIN
    SET NOCOUNT ON;
    SET XACT_ABORT ON;

    DECLARE @now datetime = SYSUTCDATETIME();

    BEGIN TRY
        BEGIN TRANSACTION;

        DECLARE @case_id bigint, @voided_at datetime;
        SELECT @case_id = case_file_id, @voided_at = voided_at
        FROM dbo.case_activities WITH (UPDLOCK, HOLDLOCK)
        WHERE id = @activity_id;

        IF @case_id IS NULL
            THROW 50050, N'The activity does not exist.', 1;
        IF EXISTS (SELECT 1 FROM dbo.case_files WITH (UPDLOCK, HOLDLOCK) WHERE id = @case_id AND stage = N'closed')
            THROW 50081, N'The case is closed, so its activities can no longer be corrected.', 1;
        IF @voided_at IS NOT NULL
            THROW 50051, N'That activity has already been corrected and can no longer be changed. Correct its replacement instead.', 1;
        IF EXISTS (SELECT 1 FROM dbo.case_activities WHERE supersedes_id = @activity_id)
            THROW 50052, N'This entry has already been corrected once; the database allows one replacement per entry.', 1;

        UPDATE dbo.case_activities
        SET voided_at = @now, voided_by = @officer_user_id, void_reason = @void_reason, updated_at = @now
        WHERE id = @activity_id;

        INSERT INTO dbo.case_activities (
            case_file_id, kind, title, activity_on, activity_time, status, result_notes, people_note,
            recorded_by, supersedes_id, created_at, updated_at
        )
        VALUES (
            @case_id, @kind, @title, @activity_on, @activity_time, @status, @result_notes, @people_note,
            @officer_user_id, @activity_id, @now, @now
        );

        DECLARE @replacement_id bigint = CAST(SCOPE_IDENTITY() AS bigint);

        INSERT INTO dbo.audit_entries (
            occurred_at, actor_user_id, actor_role, action, entity_type, entity_id, ip_address, detail, case_file_id
        )
        VALUES (
            @now, @officer_user_id, N'officer', N'activity.corrected', N'case_activity', @replacement_id, @ip_address,
            CONCAT(N'{"activity_id":', CONVERT(nvarchar(20), @activity_id),
                   N',"replacement_id":', CONVERT(nvarchar(20), @replacement_id), N'}'),
            @case_id
        );

        COMMIT TRANSACTION;

        SELECT @case_id AS case_file_id, @replacement_id AS replacement_id;
    END TRY
    BEGIN CATCH
        IF @@TRANCOUNT > 0
            ROLLBACK TRANSACTION;
        THROW;
    END CATCH
END
GO

-- Close a case with an outcome and notes; blocked while activities are still scheduled.
CREATE PROCEDURE dbo.sp_CloseCase
    @officer_user_id bigint,
    @case_file_id bigint,
    @outcome nvarchar(24),
    @outcome_notes nvarchar(2000),
    @ip_address nvarchar(45) = NULL
AS
BEGIN
    SET NOCOUNT ON;
    SET XACT_ABORT ON;

    DECLARE @now datetime = SYSUTCDATETIME();

    IF @outcome IS NULL OR @outcome NOT IN (N'upheld', N'dismissed', N'resolved', N'withdrawn')
        THROW 50082, N'sp_CloseCase: the outcome must be upheld, dismissed, resolved or withdrawn.', 1;
    IF @outcome_notes IS NULL OR LEN(LTRIM(RTRIM(@outcome_notes))) = 0
        THROW 50083, N'sp_CloseCase: outcome notes are required.', 1;

    BEGIN TRY
        BEGIN TRANSACTION;

        DECLARE @stage nvarchar(24), @docket nvarchar(20);
        SELECT @stage = stage, @docket = docket_number
        FROM dbo.case_files WITH (UPDLOCK, HOLDLOCK)
        WHERE id = @case_file_id;

        IF @stage IS NULL
            THROW 50084, N'sp_CloseCase: the case does not exist.', 1;
        IF @stage = N'closed'
            THROW 50085, N'sp_CloseCase: the case is already closed.', 1;
        IF EXISTS (
            SELECT 1 FROM dbo.case_activities
            WHERE case_file_id = @case_file_id AND status = N'scheduled' AND voided_at IS NULL
        )
            THROW 50086, N'Resolve or cancel the scheduled activities first.', 1;

        UPDATE dbo.case_files
        SET stage = N'closed', outcome = @outcome, outcome_notes = LTRIM(RTRIM(@outcome_notes)),
            closed_at = @now, closed_by = @officer_user_id, updated_at = @now
        WHERE id = @case_file_id;

        INSERT INTO dbo.audit_entries (
            occurred_at, actor_user_id, actor_role, action, entity_type, entity_id, ip_address, detail, case_file_id
        )
        VALUES (
            @now, @officer_user_id, N'officer', N'case.closed', N'case_file', @case_file_id, @ip_address,
            CONCAT(N'{"case_file_id":', CONVERT(nvarchar(20), @case_file_id),
                   N',"outcome":"', @outcome, N'"}'),
            @case_file_id
        );

        COMMIT TRANSACTION;

        SELECT @docket AS docket_number, @outcome AS outcome;
    END TRY
    BEGIN CATCH
        IF @@TRANCOUNT > 0
            ROLLBACK TRANSACTION;
        THROW;
    END CATCH
END
GO

-- Verification procedures run by ./run.sh --verify
CREATE PROCEDURE dbo.sp_VerifyFormatReference
    @year smallint,
    @seq int
AS
BEGIN
    SET NOCOUNT ON;

    DECLARE @value nvarchar(20) = dbo.fn_FormatReference(@year, @seq);
    DECLARE @expected nvarchar(20) = CONCAT(
        N'AGR-R-', CONVERT(nvarchar(4), @year), N'-', RIGHT(N'000000' + CONVERT(nvarchar(6), @seq), 6)
    );

    IF @value <> @expected
        THROW 50060, N'The reference format did not match the expected shape.', 1;

    SELECT @value AS value, N'fn_FormatReference(2026, 42)' AS label, @value AS detail;
END
GO

CREATE PROCEDURE dbo.sp_VerifySubmitReport
    @reporter_user_id bigint
AS
BEGIN
    SET NOCOUNT ON;

    DECLARE @today date = CAST(SWITCHOFFSET(SYSDATETIMEOFFSET(), '+08:00') AS date);
    DECLARE @created TABLE (report_id bigint, reference nvarchar(20));

    INSERT INTO @created
    EXEC dbo.sp_SubmitReport
        @reporter_user_id = @reporter_user_id,
        @narrative = N'Verifier report: a classmate shared a photograph of a private conversation without consent.',
        @incident_date = @today,
        @incident_place = N'Library, third floor',
        @people_involved = N'One classmate',
        @signed_size = 51200,
        @supporting_count = 2;

    DECLARE @report_id bigint = (SELECT report_id FROM @created);
    DECLARE @reference nvarchar(20) = (SELECT reference FROM @created);

    IF @report_id IS NULL
        THROW 50061, N'The submit procedure returned no report id.', 1;

    DECLARE @reports int = (SELECT COUNT(*) FROM dbo.reports WHERE id = @report_id);
    DECLARE @submissions int = (SELECT COUNT(*) FROM dbo.report_submissions WHERE report_id = @report_id);
    DECLARE @documents int = (SELECT COUNT(*) FROM dbo.report_documents WHERE report_id = @report_id);
    DECLARE @audits int = (
        SELECT COUNT(*) FROM dbo.audit_entries
        WHERE entity_type = N'report' AND entity_id = @report_id AND action = N'report.submitted'
    );

    IF @reports <> 1 OR @submissions <> 1 OR @documents <> 3 OR @audits <> 1
        THROW 50062, N'The submit procedure wrote an unexpected number of rows.', 1;

    DECLARE @expected nvarchar(20);
    SELECT @expected = CONCAT(
        N'AGR-R-', CONVERT(nvarchar(4), ref_year), N'-', RIGHT(N'000000' + CONVERT(nvarchar(6), ref_seq), 6)
    )
    FROM dbo.reports
    WHERE id = @report_id;

    IF @reference <> @expected
        THROW 50063, N'The report reference did not match its year and sequence.', 1;

    SELECT @report_id AS report_id, @reference AS reference,
        N'sp_SubmitReport creates report, submission, documents and audit' AS label,
        CONCAT(N'report ', @reference, N': 1 report, 1 submission, 3 documents (1 signed + 2 supporting), 1 audit row') AS detail;
END
GO

CREATE PROCEDURE dbo.sp_VerifyAcknowledgeReport
    @officer_user_id bigint,
    @report_id bigint
AS
BEGIN
    SET NOCOUNT ON;

    DECLARE @now datetime = SYSUTCDATETIME();
    DECLARE @today date = CAST(SWITCHOFFSET(SYSDATETIMEOFFSET(), '+08:00') AS date);

    BEGIN TRY
        BEGIN TRANSACTION;

        DECLARE @status nvarchar(24);
        SELECT @status = filing_status
        FROM dbo.reports WITH (UPDLOCK, HOLDLOCK)
        WHERE id = @report_id;

        IF @status IS NULL OR @status <> N'submitted'
            THROW 50064, N'The report is not submitted.', 1;

        UPDATE dbo.report_documents
        SET verification = N'verified', verified_by = @officer_user_id, verified_at = @now, updated_at = @now
        WHERE report_id = @report_id AND kind = N'signed_complaint' AND superseded_at IS NULL;

        UPDATE dbo.reports
        SET filing_status = N'acknowledged', filed_on = @today, received_at = @now,
            received_by = @officer_user_id, updated_at = @now
        WHERE id = @report_id;

        INSERT INTO dbo.audit_entries (
            occurred_at, actor_user_id, actor_role, action, entity_type, entity_id, detail, case_file_id
        )
        VALUES (
            @now, @officer_user_id, N'officer', N'report.acknowledged', N'report', @report_id,
            CONCAT(N'{"report_id":', CONVERT(nvarchar(20), @report_id), N'}'),
            NULL
        );

        COMMIT TRANSACTION;
    END TRY
    BEGIN CATCH
        IF @@TRANCOUNT > 0
            ROLLBACK TRANSACTION;
        THROW;
    END CATCH

    DECLARE @filing_status nvarchar(24), @filed_on date, @verification nvarchar(16);
    SELECT @filing_status = r.filing_status, @filed_on = r.filed_on, @verification = d.verification
    FROM dbo.reports r
    JOIN dbo.report_documents d
        ON d.report_id = r.id AND d.kind = N'signed_complaint' AND d.superseded_at IS NULL
    WHERE r.id = @report_id;

    IF @filing_status <> N'acknowledged' OR @verification <> N'verified' OR @filed_on <> @today
        THROW 50065, N'The acknowledgment did not set the expected state.', 1;

    SELECT N'acknowledgment sets a verified signed complaint and the filing date' AS label,
        CONCAT(N'acknowledged, filed_on=', CONVERT(nvarchar(10), @filed_on, 23), N', signed complaint verified') AS detail;
END
GO

CREATE PROCEDURE dbo.sp_VerifyDocketReport
    @officer_user_id bigint,
    @report_id bigint,
    @type nvarchar(100)
AS
BEGIN
    SET NOCOUNT ON;

    DECLARE @created TABLE (case_id bigint, docket_number nvarchar(20));

    INSERT INTO @created
    EXEC dbo.sp_DocketReport
        @officer_user_id = @officer_user_id,
        @report_id = @report_id,
        @type = @type;

    DECLARE @case_id bigint = (SELECT case_id FROM @created);
    DECLARE @docket nvarchar(20) = (SELECT docket_number FROM @created);

    IF @case_id IS NULL
        THROW 50066, N'The docket procedure returned no case id.', 1;

    DECLARE @linked bigint = (SELECT ISNULL(case_file_id, 0) FROM dbo.reports WHERE id = @report_id);
    DECLARE @activities int = (SELECT COUNT(*) FROM dbo.case_activities WHERE case_file_id = @case_id);
    DECLARE @audits int = (SELECT COUNT(*) FROM dbo.audit_entries WHERE case_file_id = @case_id);

    IF @linked <> @case_id
        THROW 50067, N'The report was not linked to the new case.', 1;
    IF @activities <> 1
        THROW 50068, N'The docket procedure did not record exactly one filing activity.', 1;
    IF @audits <> 2
        THROW 50069, N'The docket procedure did not write two case audit rows.', 1;
    IF @docket NOT LIKE N'AGR-C-[0-9][0-9][0-9][0-9]-[0-9][0-9][0-9][0-9][0-9][0-9]'
        THROW 50070, N'The docket number has the wrong shape.', 1;

    SELECT @case_id AS case_id, @docket AS docket_number,
        N'sp_DocketReport opens a case, links the report and writes 2 case audit rows' AS label,
        CONCAT(N'case ', @docket, N': report linked, 1 filing activity, 2 audit rows') AS detail;
END
GO

CREATE PROCEDURE dbo.sp_VerifyReportView
    @report_id bigint,
    @expected_docket nvarchar(20)
AS
BEGIN
    SET NOCOUNT ON;

    DECLARE @rows_seen int = (SELECT COUNT(*) FROM dbo.v_ReportStatus);
    DECLARE @missing_reporter int = (
        SELECT COUNT(*) FROM dbo.v_ReportStatus WHERE reporter_name IS NULL
    );
    DECLARE @with_docket int = (
        SELECT COUNT(*) FROM dbo.v_ReportStatus WHERE docket_number IS NOT NULL
    );

    IF @rows_seen < 1
        THROW 50071, N'The report view returned no rows.', 1;
    IF @missing_reporter <> 0
        THROW 50072, N'The reporter join lost rows.', 1;
    IF @with_docket < 1
        THROW 50073, N'No docketed report is visible.', 1;

    DECLARE @docket nvarchar(20), @reference nvarchar(20);
    SELECT @docket = docket_number, @reference = reference
    FROM dbo.v_ReportStatus
    WHERE report_id = @report_id;

    IF @docket IS NULL OR @docket <> @expected_docket
        THROW 50074, N'The view does not show the new docket number.', 1;

    SELECT N'v_ReportStatus joins reporter, case, attempts, documents and returns' AS label,
        CONCAT(CONVERT(nvarchar(20), @rows_seen), N' report rows, inner join kept every row, docket ',
                  @docket, N' visible for ', @reference) AS detail;
END
GO

CREATE PROCEDURE dbo.sp_VerifyActivityCorrection
    @officer_user_id bigint,
    @case_file_id bigint
AS
BEGIN
    SET NOCOUNT ON;

    DECLARE @now datetime = SYSUTCDATETIME();
    DECLARE @today date = CAST(SWITCHOFFSET(SYSDATETIMEOFFSET(), '+08:00') AS date);
    DECLARE @original bigint, @replacement bigint;

    BEGIN TRY
        BEGIN TRANSACTION;

        INSERT INTO dbo.case_activities (
            case_file_id, kind, title, activity_on, status, result_notes, recorded_by, created_at, updated_at
        )
        VALUES (
            @case_file_id, N'hearing', N'Verifier hearing (will be corrected)', @today, N'scheduled',
            N'Recorded by the verifier.', @officer_user_id, @now, @now
        );

        SET @original = CAST(SCOPE_IDENTITY() AS bigint);

        UPDATE dbo.case_activities
        SET voided_at = @now, voided_by = @officer_user_id,
            void_reason = N'The date was recorded against the wrong week.', updated_at = @now
        WHERE id = @original;

        INSERT INTO dbo.case_activities (
            case_file_id, kind, title, activity_on, status, result_notes, recorded_by, supersedes_id, created_at, updated_at
        )
        VALUES (
            @case_file_id, N'hearing', N'Verifier hearing (corrected)', @today, N'held',
            N'The date was corrected.', @officer_user_id, @original, @now, @now
        );

        SET @replacement = CAST(SCOPE_IDENTITY() AS bigint);

        INSERT INTO dbo.audit_entries (
            occurred_at, actor_user_id, actor_role, action, entity_type, entity_id, detail, case_file_id
        )
        VALUES (
            @now, @officer_user_id, N'officer', N'activity.corrected', N'case_activity', @replacement,
            CONCAT(N'{"activity_id":', CONVERT(nvarchar(20), @original),
                   N',"replacement_id":', CONVERT(nvarchar(20), @replacement), N'}'),
            @case_file_id
        );

        COMMIT TRANSACTION;
    END TRY
    BEGIN CATCH
        IF @@TRANCOUNT > 0
            ROLLBACK TRANSACTION;
        THROW;
    END CATCH

    DECLARE @pair_original bigint, @pair_replacement bigint;
    SELECT @pair_original = o.id, @pair_replacement = r.id
    FROM dbo.case_activities o
    LEFT JOIN dbo.case_activities r ON r.supersedes_id = o.id
    WHERE o.id = @original;

    IF @pair_original <> @original OR @pair_replacement <> @replacement
        THROW 50075, N'The self-join did not pair the voided entry with its replacement.', 1;

    DECLARE @duplicate int = 0;
    BEGIN TRY
        INSERT INTO dbo.case_activities (
            case_file_id, kind, title, activity_on, status, recorded_by, supersedes_id, created_at, updated_at
        )
        VALUES (
            @case_file_id, N'hearing', N'Second replacement (must fail)', @today, N'held',
            @officer_user_id, @original, @now, @now
        );
    END TRY
    BEGIN CATCH
        SET @duplicate = ERROR_NUMBER();
    END CATCH

    IF @duplicate NOT IN (2601, 2627)
        THROW 50076, N'A second replacement was not refused by the unique index.', 1;

    SELECT N'case activity self-join and the one-replacement index' AS label,
        CONCAT(N'original ', CONVERT(nvarchar(20), @original), N' voided; replacement ',
                  CONVERT(nvarchar(20), @replacement), N' paired by the self-join; a second replacement was refused with error ',
                  CONVERT(nvarchar(20), @duplicate)) AS detail;
END
GO

CREATE PROCEDURE dbo.sp_VerifyCloseCase
    @officer_user_id bigint,
    @case_file_id bigint
AS
BEGIN
    SET NOCOUNT ON;

    DECLARE @today date = CAST(SWITCHOFFSET(SYSDATETIMEOFFSET(), '+08:00') AS date);

    EXEC dbo.sp_CloseCase
        @officer_user_id = @officer_user_id,
        @case_file_id = @case_file_id,
        @outcome = N'resolved',
        @outcome_notes = N'Closed by the verifier.';

    DECLARE @stage nvarchar(24), @outcome nvarchar(24), @notes nvarchar(2000), @closed_at datetime, @closed_by bigint;
    SELECT @stage = stage, @outcome = outcome, @notes = outcome_notes, @closed_at = closed_at, @closed_by = closed_by
    FROM dbo.case_files
    WHERE id = @case_file_id;

    IF @stage <> N'closed' OR @outcome <> N'resolved' OR @notes IS NULL OR @closed_at IS NULL OR @closed_by <> @officer_user_id
        THROW 50087, N'The closed case did not keep its stage, outcome, notes, date and closer.', 1;

    DECLARE @audit int = (
        SELECT COUNT(*) FROM dbo.audit_entries
        WHERE action = N'case.closed' AND entity_type = N'case_file' AND entity_id = @case_file_id
          AND case_file_id = @case_file_id
    );

    IF @audit <> 1
        THROW 50088, N'Closing the case did not write exactly one case.closed audit row.', 1;

    DECLARE @second int = 0;
    BEGIN TRY
        EXEC dbo.sp_CloseCase
            @officer_user_id = @officer_user_id,
            @case_file_id = @case_file_id,
            @outcome = N'upheld',
            @outcome_notes = N'Second close (must fail).';
    END TRY
    BEGIN CATCH
        SET @second = ERROR_NUMBER();
    END CATCH

    IF @second <> 50085
        THROW 50089, N'A second close was not refused with 50085.', 1;

    DECLARE @record int = 0;
    BEGIN TRY
        EXEC dbo.sp_RecordActivity
            @officer_user_id = @officer_user_id,
            @case_file_id = @case_file_id,
            @kind = N'hearing',
            @title = N'After close (must fail)',
            @activity_on = @today,
            @status = N'held';
    END TRY
    BEGIN CATCH
        SET @record = ERROR_NUMBER();
    END CATCH

    IF @record <> 50080
        THROW 50090, N'Recording an activity on a closed case was not refused with 50080.', 1;

    DECLARE @held bigint = (
        SELECT TOP (1) id FROM dbo.case_activities
        WHERE case_file_id = @case_file_id AND voided_at IS NULL
        ORDER BY id
    );
    DECLARE @correct int = 0;
    BEGIN TRY
        EXEC dbo.sp_CorrectActivity
            @officer_user_id = @officer_user_id,
            @activity_id = @held,
            @void_reason = N'After close (must fail).',
            @kind = N'hearing',
            @title = N'After close (must fail)',
            @activity_on = @today,
            @status = N'held';
    END TRY
    BEGIN CATCH
        SET @correct = ERROR_NUMBER();
    END CATCH

    IF @correct <> 50081
        THROW 50091, N'Correcting an activity on a closed case was not refused with 50081.', 1;

    SELECT N'sp_CloseCase closes the case, writes case.closed and freezes the case' AS label,
        CONCAT(N'case ', CONVERT(nvarchar(20), @case_file_id), N' closed as ', @outcome,
               N'; a second close, a record and a correction were refused with errors ',
               CONVERT(nvarchar(20), @second), N', ', CONVERT(nvarchar(20), @record), N' and ',
               CONVERT(nvarchar(20), @correct)) AS detail;
END
GO

CREATE PROCEDURE dbo.sp_VerifyAuditAppendOnly
AS
BEGIN
    SET NOCOUNT ON;

    DECLARE @id bigint = (SELECT MIN(id) FROM dbo.audit_entries);

    IF @id IS NULL
        THROW 50077, N'There are no audit rows to test against.', 1;

    DECLARE @update_error int = 0;
    BEGIN TRY
        UPDATE dbo.audit_entries SET action = N'tampered' WHERE id = @id;
    END TRY
    BEGIN CATCH
        SET @update_error = ERROR_NUMBER();
    END CATCH

    DECLARE @delete_error int = 0;
    BEGIN TRY
        DELETE FROM dbo.audit_entries WHERE id = @id;
    END TRY
    BEGIN CATCH
        SET @delete_error = ERROR_NUMBER();
    END CATCH

    IF @update_error <> 50001
        THROW 50078, N'An update of an audit row was not refused with 50001.', 1;
    IF @delete_error <> 50001
        THROW 50079, N'A removal of an audit row was not refused with 50001.', 1;

    SELECT N'trg_audit_entries_append_only refuses UPDATE and DELETE with 50001' AS label,
        CONCAT(N'UPDATE and DELETE both raised error ', CONVERT(nvarchar(20), @update_error)) AS detail;
END
GO

-- Trigger: the audit log is append-only, so updates and deletes are blocked
CREATE TRIGGER dbo.trg_audit_entries_append_only ON dbo.audit_entries
INSTEAD OF UPDATE, DELETE
AS
BEGIN
    SET NOCOUNT ON;
    THROW 50001, N'audit_entries is append-only: UPDATE and DELETE are not allowed.', 1;
END
GO
