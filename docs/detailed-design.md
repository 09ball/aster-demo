# Aster Grievance Portal: Detailed Design Report

Every table, field, form and screen below comes from `sql/schema.sql`,
`src/pages.php` and `src/actions.php`.

---

## System Composition

### System Composition Diagram

```mermaid
flowchart TD
    ROOT["Aster Grievance Portal"]

    ROOT --> AUTH["Sign In / Sign Out"]
    ROOT --> STU["Student Module"]
    ROOT --> OFF["Grievance Office Module"]
    ROOT --> REF["Handbook"]

    STU --> S1["My Reports (Dashboard)"]
    STU --> S2["File a Report"]
    STU --> S3["Correct and Resubmit"]
    STU --> S4["View Report Status"]

    OFF --> T["Transactions"]
    OFF --> Q["Query"]
    OFF --> R["Reports / Audit"]

    T --> T1["Acknowledge Report"]
    T --> T2["Return Report"]
    T --> T3["Docket Report (Open Case)"]
    T --> T4["Record Case Activity"]
    T --> T5["Correct Case Activity"]
    T --> T6["Close Case"]

    Q --> Q1["Report Register"]
    Q --> Q2["Cases List"]
    Q --> Q3["Case Overview"]

    R --> R1["Office Dashboard"]
    R --> R2["Case Audit Trail"]
    R --> R3["System Audit Trail"]
```

---

## Source Documents

### Source Documents Inventory

| Forms | Description |
|---|---|
| Login | Used to input the user's registered email address and password. |
| Grievance Complaint (Signed Complaint) | The signed complaint of the student. It holds the narrative of the incident, the incident date and place, and the people involved. It is attached to every report. |
| Supporting Documents | Up to 4 optional files that back the complaint, such as screenshots or letters. |
| Return Notice | Used by the Grievance Office to tell the student why the report was returned and what to correct. |
| Case Docket Form | Used to open a case from an acknowledged report and to classify the case type. |
| Case Activity Record | Used to record hearings, consultations, meetings and filings done on a case, with their date, status and result. |
| Case Closure Form | Used to record the final outcome of a case and the notes that explain it. |

---

## Data Requirements

| | Data | Description |
|---|---|---|
| **Login Data** | Email | Refers to the registered email address of the user. |
| | Password | Refers to the password of the user. It is stored as a hash. |
| | Role | Refers to the type of the user: Student or Grievance Office. |
| **Report** | Reference Number | Refers to the system-generated number of the report (AGR-R-YYYY-NNNNNN). |
| | Narrative | Refers to the student's account of the incident. |
| | Incident Date | Refers to the date the incident happened. |
| | Incident Place | Refers to where the incident happened. |
| | People Involved | Refers to the persons involved in the incident. |
| | Filing Status | Refers to the status of the report: Submitted, Returned or Acknowledged. |
| | Date Filed | Refers to the official filing date given when the report is acknowledged. |
| **Report Submission** | Submission Type | Refers to whether the attempt is the initial submission or a correction. |
| | File Count | Refers to the number of documents attached to the attempt (1 to 5). |
| | Total Size | Refers to the total size of the attached documents. |
| **Report Document** | Document Type | Refers to the kind of file: Signed complaint or Supporting document. |
| | File Name | Refers to the original name of the uploaded file. |
| | File Size | Refers to the size of the file in bytes. |
| | Verification | Refers to the check status of the file: Pending, Verified or Rejected. |
| **Report Return** | Reason | Refers to why the report was returned to the student. |
| | Explanation | Refers to the officer's details on the return. Required when the reason is Other. |
| **Case File** | Docket Number | Refers to the system-generated number of the case (AGR-C-YYYY-NNNNNN). |
| | Case Type | Refers to the classification of the case: Academic integrity, Campus conduct, Harassment or Other. |
| | Stage | Refers to the current stage of the case: Received or Closed. |
| | Date Opened | Refers to the date and time the case was opened. |
| | Outcome | Refers to the final result of a closed case: Upheld, Dismissed, Resolved or Withdrawn. |
| | Outcome Notes | Refers to the officer's explanation of the outcome. |
| | Date Closed | Refers to the date and time the case was closed. |
| **Case Activity** | Title | Refers to the name of the activity. |
| | Kind | Refers to the type of activity: Hearing, Consultation, Meeting, Filing or Other. |
| | Activity Date / Time | Refers to when the activity is or was held. |
| | Status | Refers to the status of the activity: Scheduled, Held, Postponed or Cancelled. |
| | Result Notes | Refers to the outcome of the activity. |
| | Void Reason | Refers to why an activity entry was corrected and replaced. |
| **Audit Entry** | Action | Refers to what was done, such as Report submitted or Case opened. |
| | Actor | Refers to the user who did the action and their role. |
| | Date and Time | Refers to when the action happened. |
| | IP Address | Refers to the address the action came from. |

---

## People Requirements

| People | Description |
|---|---|
| Student (Complainant) | The person who files a grievance report through the portal. They can submit a report, view its status and audit trail, and correct and resubmit a report that was returned. |
| Grievance Officer | The staff member of the Grievance Office who reviews reports. They acknowledge or return submitted reports, open cases from acknowledged reports, record and correct case activities, close cases with an outcome, and view the audit trail. |
| System Administrator | The person responsible for maintaining the system and its SQL Server database. They create the database and its login, run the setup and verification script (`bin/db.php`), keep backups, and protect the system from unauthorized access. |

---

## Database

### Database Dictionary

Length is the declared size. SQL Server's `sp_help` shows `nvarchar` lengths
doubled (in bytes), so `nvarchar(255)` appears there as 510 and
`nvarchar(max)` as -1.

#### Users Table (`users`)

| # | Column_name | Type | Length | Nullable | Key / Default | Description |
|---|---|---|---|---|---|---|
| 1 | id | bigint | 8 | no | PK, identity | Unique ID of the user |
| 2 | name | nvarchar | 255 | no | | Full name |
| 3 | email | nvarchar | 255 | no | Unique | Sign-in email |
| 4 | email_verified_at | datetime | 8 | yes | | When the email was verified |
| 5 | password | nvarchar | 255 | no | | Password hash |
| 6 | role | nvarchar | 32 | no | `student` or `officer` | User type |
| 7 | is_active | bit | 1 | no | Default 1 | Whether the account can sign in |
| 8 | must_change_password | bit | 1 | no | Default 0 | Forces a password change |
| 9 | remember_token | nvarchar | 100 | yes | | "Remember me" token |
| 10 | created_at | datetime | 8 | yes | | Date created |
| 11 | updated_at | datetime | 8 | yes | | Date last updated |

#### Case Files Table (`case_files`)

| # | Column_name | Type | Length | Nullable | Key / Default | Description |
|---|---|---|---|---|---|---|
| 1 | id | bigint | 8 | no | PK, identity | Unique ID of the case |
| 2 | docket_year | smallint | 2 | no | Unique with docket_seq | Year part of the docket number |
| 3 | docket_seq | int | 4 | no | 1–999999 | Sequence part of the docket number |
| 4 | docket_number | nvarchar (computed) | 18 | no | Unique, persisted | `AGR-C-YYYY-NNNNNN` |
| 5 | type | nvarchar | 100 | no | academic_integrity, campus_conduct, harassment, other | Case type |
| 6 | stage | nvarchar | 24 | no | Default `received`; received, closed | Case stage |
| 7 | summary | nvarchar | 255 | yes | | Short summary |
| 8 | opened_at | datetime | 8 | no | | When the case was opened |
| 9 | opened_by | bigint | 8 | no | FK → users.id | Officer who opened it |
| 10 | outcome | nvarchar | 24 | yes | upheld, dismissed, resolved, withdrawn; required when closed | Final outcome |
| 11 | outcome_notes | nvarchar | 2000 | yes | Required when closed | Explanation of the outcome |
| 12 | closed_at | datetime | 8 | yes | Required when closed | When the case was closed |
| 13 | closed_by | bigint | 8 | yes | FK → users.id; required when closed | Officer who closed it |
| 14 | created_at | datetime | 8 | yes | | Date created |
| 15 | updated_at | datetime | 8 | yes | | Date last updated |

#### Reports Table (`reports`)

| # | Column_name | Type | Length | Nullable | Key / Default | Description |
|---|---|---|---|---|---|---|
| 1 | id | bigint | 8 | no | PK, identity | Unique ID of the report |
| 2 | ref_year | smallint | 2 | no | Unique with ref_seq | Year part of the reference |
| 3 | ref_seq | int | 4 | no | 1–999999 | Sequence part of the reference |
| 4 | reference | nvarchar (computed) | 18 | no | Unique, persisted | `AGR-R-YYYY-NNNNNN` |
| 5 | channel | nvarchar | 16 | no | Default `portal` | How the report was filed |
| 6 | filing_status | nvarchar | 24 | no | submitted, returned, acknowledged | Current status |
| 7 | reporter_user_id | bigint | 8 | no | FK → users.id | Student who filed it |
| 8 | submitted_at | datetime | 8 | no | | When it was submitted |
| 9 | incident_date | date | 3 | yes | | Date of the incident |
| 10 | incident_place | nvarchar | 255 | yes | | Place of the incident |
| 11 | narrative | nvarchar | max | no | 1–10,000 chars | Account of the incident |
| 12 | people_involved | nvarchar | 2000 | yes | | People involved |
| 13 | filed_on | date | 3 | yes | Required when acknowledged | Official filing date |
| 14 | received_at | datetime | 8 | yes | Required when acknowledged | When the office received it |
| 15 | received_by | bigint | 8 | yes | FK → users.id | Officer who received it |
| 16 | original_requested_at | datetime | 8 | yes | | When the paper original was requested |
| 17 | original_requested_by | bigint | 8 | yes | FK → users.id | Officer who requested it |
| 18 | original_request_note | nvarchar | 2000 | yes | | Note on the request |
| 19 | original_received_at | datetime | 8 | yes | | When the original arrived |
| 20 | original_received_by | bigint | 8 | yes | FK → users.id | Officer who received the original |
| 21 | case_file_id | bigint | 8 | yes | FK → case_files.id | Case the report is docketed into |
| 22 | created_at | datetime | 8 | yes | | Date created |
| 23 | updated_at | datetime | 8 | yes | | Date last updated |

#### Report Submissions Table (`report_submissions`)

| # | Column_name | Type | Length | Nullable | Key / Default | Description |
|---|---|---|---|---|---|---|
| 1 | id | bigint | 8 | no | PK, identity | Unique ID of the attempt |
| 2 | report_id | bigint | 8 | no | FK → reports.id | Report it belongs to |
| 3 | kind | nvarchar | 16 | no | initial, correction | Submission type |
| 4 | submission_token | uniqueidentifier | 16 | no | Unique per submitter | Blocks double submits |
| 5 | readiness_acknowledged_at | datetime | 8 | no | ≤ submitted_at | When the student confirmed the notice |
| 6 | notice_version | nvarchar | 100 | no | | Version of the notice shown |
| 7 | submitted_by | bigint | 8 | no | FK → users.id | Student who submitted |
| 8 | submitted_at | datetime | 8 | no | | When it was submitted |
| 9 | narrative | nvarchar | max | no | 1–10,000 chars | Narrative at that attempt |
| 10 | file_count | smallint | 2 | no | 1–5 | Number of files |
| 11 | total_bytes | int | 4 | no | 1–26,214,400 | Total size of the files |
| 12 | created_at | datetime | 8 | yes | | Date created |
| 13 | updated_at | datetime | 8 | yes | | Date last updated |

#### Report Documents Table (`report_documents`)

| # | Column_name | Type | Length | Nullable | Key / Default | Description |
|---|---|---|---|---|---|---|
| 1 | id | bigint | 8 | no | PK, identity | Unique ID of the document |
| 2 | report_id | bigint | 8 | no | FK → reports.id | Report it belongs to |
| 3 | report_submission_id | bigint | 8 | no | FK → report_submissions.id | Attempt it was uploaded with |
| 4 | kind | nvarchar | 24 | no | signed_complaint, supporting | Document type |
| 5 | uploaded_by | bigint | 8 | no | FK → users.id | Who uploaded it |
| 6 | uploaded_at | datetime | 8 | no | | When it was uploaded |
| 7 | storage_path | nvarchar | 500 | no | Unique | Where the file is stored |
| 8 | original_name | nvarchar | 255 | no | | Original file name |
| 9 | detected_mime | nvarchar | 127 | no | | File type |
| 10 | size_bytes | bigint | 8 | no | 1–10,485,760 | File size |
| 11 | sha256 | char | 64 | no | Hex only | File checksum |
| 12 | verification | nvarchar | 16 | no | Default `pending`; verified, rejected | Check status |
| 13 | verified_by | bigint | 8 | yes | FK → users.id | Officer who verified it |
| 14 | verified_at | datetime | 8 | yes | | When it was verified |
| 15 | superseded_at | datetime | 8 | yes | | When a correction replaced it |
| 16 | created_at | datetime | 8 | yes | | Date created |
| 17 | updated_at | datetime | 8 | yes | | Date last updated |

#### Report Returns Table (`report_returns`)

| # | Column_name | Type | Length | Nullable | Key / Default | Description |
|---|---|---|---|---|---|---|
| 1 | id | bigint | 8 | no | PK, identity | Unique ID of the return |
| 2 | report_id | bigint | 8 | no | FK → reports.id | Report returned |
| 3 | report_submission_id | bigint | 8 | no | FK → report_submissions.id | Attempt returned |
| 4 | reason | nvarchar | 40 | no | 7 fixed reasons | Why it was returned |
| 5 | explanation | nvarchar | 2000 | yes | Required when reason is `other` | Officer's details |
| 6 | returned_by | bigint | 8 | no | FK → users.id | Officer who returned it |
| 7 | returned_at | datetime | 8 | no | | When it was returned |
| 8 | created_at | datetime | 8 | yes | | Date created |
| 9 | updated_at | datetime | 8 | yes | | Date last updated |

#### Case Activities Table (`case_activities`)

| # | Column_name | Type | Length | Nullable | Key / Default | Description |
|---|---|---|---|---|---|---|
| 1 | id | bigint | 8 | no | PK, identity | Unique ID of the activity |
| 2 | case_file_id | bigint | 8 | no | FK → case_files.id | Case it belongs to |
| 3 | kind | nvarchar | 32 | no | hearing, consultation, meeting, filing, other | Activity type |
| 4 | title | nvarchar | 160 | no | Not empty | Activity name |
| 5 | activity_on | date | 3 | no | | Activity date |
| 6 | activity_time | time | 5 | yes | | Activity time |
| 7 | status | nvarchar | 24 | no | scheduled, held, postponed, cancelled | Activity status |
| 8 | result_notes | nvarchar | 2000 | yes | | Outcome |
| 9 | people_note | nvarchar | 500 | yes | | People present |
| 10 | recorded_by | bigint | 8 | no | FK → users.id | Officer who recorded it |
| 11 | supersedes_id | bigint | 8 | yes | FK → case_activities.id, unique | Entry this one replaces |
| 12 | voided_at | datetime | 8 | yes | Set with voided_by and void_reason | When it was voided |
| 13 | voided_by | bigint | 8 | yes | FK → users.id | Officer who voided it |
| 14 | void_reason | nvarchar | 2000 | yes | | Why it was voided |
| 15 | created_at | datetime | 8 | yes | | Date created |
| 16 | updated_at | datetime | 8 | yes | | Date last updated |

#### Audit Entries Table (`audit_entries`)

| # | Column_name | Type | Length | Nullable | Key / Default | Description |
|---|---|---|---|---|---|---|
| 1 | id | bigint | 8 | no | PK, identity | Unique ID of the entry |
| 2 | occurred_at | datetime | 8 | no | | When it happened |
| 3 | actor_user_id | bigint | 8 | yes | FK → users.id | Who did it |
| 4 | actor_role | nvarchar | 32 | yes | | Their role at the time |
| 5 | action | nvarchar | 100 | no | | Action code, e.g. `report.submitted` |
| 6 | entity_type | nvarchar | 100 | yes | | Kind of record affected |
| 7 | entity_id | bigint | 8 | yes | | ID of the record affected |
| 8 | case_file_id | bigint | 8 | yes | FK → case_files.id | Related case |
| 9 | ip_address | nvarchar | 45 | yes | | Source IP address |
| 10 | detail | nvarchar | max | yes | | Extra details (JSON) |

Rows in `audit_entries` cannot be updated or deleted. The trigger
`trg_audit_entries_append_only` blocks it.

---

## Input Forms

### Input Inventory

| Form Name | Description |
|---|---|
| Login | Two textboxes where the user enters their email and password. |
| File a Report | Found under New report in the student's menu. It lets the student enter the narrative, incident date and place, people involved, and the attached documents. |
| Correct and Resubmit | The File a Report form, prefilled from a returned report. It lets the student fix and resubmit the report under the same reference number. |
| Acknowledge Report | Found on the Report Review screen. It lets the officer accept a submitted report as officially filed. |
| Return Report | Found on the Report Review screen. It lets the officer send a report back to the student with a reason. |
| Docket Report | Found on an acknowledged report. It lets the officer open a case from the report by choosing a case type. |
| Record Activity | Found on the Activities tab of a case. It lets the officer add a hearing, meeting or other activity. |
| Correct Activity | Found beside each activity on the Activities tab. It voids the entry and records a corrected one in its place. |
| Close Case | Found on the Case Overview of an open case. It lets the officer close the case with an outcome and notes. A case with scheduled activities cannot be closed. |

### Input Forms Data Dictionary

| Form and Data | Data Type | Actions Permitted | Allow Nulls |
|---|---|---|---|
| **Login** | | | |
| • Email | Nvarchar(255) | SIGN IN | NO |
| • Password | Nvarchar(255) | SIGN IN | NO |
| **File a Report / Correct and Resubmit** | | | |
| • Narrative | Nvarchar(MAX), up to 10,000 chars | SUBMIT, RESUBMIT, CANCEL | NO |
| • Incident Date | Date | SUBMIT, RESUBMIT, CANCEL | YES |
| • Incident Place | Nvarchar(255) | SUBMIT, RESUBMIT, CANCEL | YES |
| • People Involved | Nvarchar(2000) | SUBMIT, RESUBMIT, CANCEL | YES |
| • Supporting Documents (count) | Smallint (0–4) | SUBMIT, RESUBMIT, CANCEL | NO |
| • Signed Complaint Size | Bigint (1–10,485,760 bytes) | SUBMIT, RESUBMIT, CANCEL | NO |
| **Acknowledge Report** | | | |
| • Report ID | Bigint (hidden) | ACKNOWLEDGE | NO |
| **Return Report** | | | |
| • Reason | Nvarchar(40) | RETURN | NO |
| • Explanation | Nvarchar(2000) | RETURN | YES (NO when reason is Other) |
| **Docket Report** | | | |
| • Case Type | Nvarchar(100) | OPEN CASE | NO |
| **Record Activity** | | | |
| • Title | Nvarchar(160) | RECORD | NO |
| • Kind | Nvarchar(32) | RECORD | NO |
| • Status | Nvarchar(24) | RECORD | NO |
| • Date | Date | RECORD | NO |
| • Time | Time | RECORD | YES |
| • Result Notes | Nvarchar(2000) | RECORD | YES |
| • People Note | Nvarchar(500) | RECORD | YES |
| **Correct Activity** | | | |
| • Title | Nvarchar(160) | VOID AND REPLACE | NO |
| • Kind | Nvarchar(32) | VOID AND REPLACE | NO |
| • Status | Nvarchar(24) | VOID AND REPLACE | NO |
| • Date | Date | VOID AND REPLACE | NO |
| • Time | Time | VOID AND REPLACE | YES |
| • Result Notes | Nvarchar(2000) | VOID AND REPLACE | YES |
| • Reason for the Correction | Nvarchar(2000) | VOID AND REPLACE | NO |
| **Close Case** | | | |
| • Outcome | Nvarchar(24) | CLOSE CASE | NO |
| • Outcome Notes | Nvarchar(2000) | CLOSE CASE | NO |

There is no EDIT or DELETE on these forms. The design keeps history: a
returned report is corrected by resubmitting, and an activity is corrected by
voiding it and recording a replacement. A closed case cannot be reopened,
and its activities can no longer be recorded or corrected.

---

## Screens

### Screen Navigation Diagram

```mermaid
flowchart LR
    LOGIN["Login"] --> ROLE{"Role"}

    ROLE -->|Student| SD["My Reports (Dashboard)"]
    SD --> NEW["File a Report"]
    SD --> RD["Report Detail"]
    RD -->|Returned| COR["Correct and Resubmit"]
    NEW --> RD
    COR --> RD

    ROLE -->|Grievance Office| OD["Office Dashboard"]
    OD --> REG["Report Register"]
    REG --> REV["Report Review<br/>(Acknowledge / Return / Docket)"]
    OD --> CASES["Cases"]
    REV -->|Docket| CO
    CASES --> CO["Case Overview"]
    CO --> CA["Case Activities"]
    CO --> CAU["Case Audit Trail"]
    CO --> CLOSE["Close Case"]
    OD --> AUD["Audit Trail"]

    SD --> HB["Handbook"]
    OD --> HB
    SD --> OUT["Sign Out"]
    OD --> OUT
    OUT --> LOGIN
```

### Screen Description / Layout

| Screen | Description |
|---|---|
| Login Screen | Provides the security of the system. The user signs in with their email and password, and is taken to the dashboard for their role. |
| My Reports (Student Dashboard) | Lists the student's own reports with their reference number and filing status, and has a New report button. |
| File a Report | Lets the student fill in the complaint and attach the signed complaint and supporting documents. |
| Report Detail (Student) | Shows one report: the complaint, its documents, its submission attempts and its audit trail. A returned report shows why it was returned and a Correct report button. Once its case is closed, it shows the case outcome. |
| Correct and Resubmit | The File a Report screen, prefilled from the returned report. The reference number stays the same. |
| Office Dashboard | Shows the queue counts, the open and closed case counts, and the next reports waiting for the Grievance Office. |
| Report Register | Lists every report. It can be filtered by status. |
| Report Review | Lets the officer acknowledge or return a submitted report, and docket an acknowledged one into a case. |
| Cases | Lists all cases with their docket number, type, stage, outcome, and number of reports and activities. |
| Case Overview | Shows the case details and the reports linked to it. An open case has a Close the case form; a closed case shows its outcome, notes and closing date. |
| Case Activities | Lets the officer record activities on a case and correct them. A voided entry is shown beside its replacement. |
| Case Audit Trail | Shows the audit entries recorded against one case, newest first. |
| Audit Trail | Shows the latest audit entries across the whole system. The entries cannot be changed. |
| Handbook | Static reference content for both students and officers. |
| Sign Out | Ends the session and returns the user to the Login screen. |
