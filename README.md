# Aster Grievance Portal

A small PHP web app for a fictional university grievance office. Students file
complaints; the grievance office returns, acknowledges and dockets them into
cases.

## Screenshots

Every page in the app, taken with the seeded demo accounts. Select a thumbnail to
open the full-size image. Routes are relative to `http://127.0.0.1:8088/index.php`.

| Page | Route | Role | Screenshot | Description |
|---|---|---|---|---|
| Sign in | `?r=login` | Anyone | [<img src="docs/screenshots/sign-in.png" width="220" alt="Sign in">](docs/screenshots/sign-in.png) | Email and password form, with the shared demo password shown for the throwaway gate. |
| My reports | `?r=home` | Student | [<img src="docs/screenshots/student-reports.png" width="220" alt="My reports">](docs/screenshots/student-reports.png) | The student's own reports with their filing status, and the New report button. |
| File a report | `?r=report-new` | Student | [<img src="docs/screenshots/student-file-report.png" width="220" alt="File a report">](docs/screenshots/student-file-report.png) | Narrative, incident details and the simulated document sizes. Nothing is really uploaded. |
| Report (submitted) | `?r=report&id=…` | Student | [<img src="docs/screenshots/student-report-detail.png" width="220" alt="Report (submitted)">](docs/screenshots/student-report-detail.png) | A submitted report: complaint, documents, upload attempts and its audit trail. |
| Report (returned) | `?r=report&id=…` | Student | [<img src="docs/screenshots/student-report-returned.png" width="220" alt="Report (returned)">](docs/screenshots/student-report-returned.png) | A returned report shows why it was returned and a Correct report button. |
| Correct and resubmit | `?r=report-new&prior_report_id=…` | Student | [<img src="docs/screenshots/student-correct-resubmit.png" width="220" alt="Correct and resubmit">](docs/screenshots/student-correct-resubmit.png) | The same form prefilled from the returned report. The reference stays the same. |
| Report (docketed) | `?r=report&id=…` | Student | [<img src="docs/screenshots/student-report-docketed.png" width="220" alt="Report (docketed)">](docs/screenshots/student-report-docketed.png) | The student's view once the report is acknowledged and linked to a case. |
| Report (closed) | `?r=report&id=…` | Student | [<img src="docs/screenshots/student-report-closed.png" width="220" alt="Report (closed)">](docs/screenshots/student-report-closed.png) | Once the case is closed the student sees the outcome, closing date and the officer's notes. |
| Dashboard | `?r=home` | Officer | [<img src="docs/screenshots/officer-dashboard.png" width="220" alt="Dashboard">](docs/screenshots/officer-dashboard.png) | Counts of reports, open and closed cases, and the next reports waiting for the Grievance Office. |
| Report register | `?r=reports` | Officer | [<img src="docs/screenshots/officer-report-register.png" width="220" alt="Report register">](docs/screenshots/officer-report-register.png) | Every report, filterable by status. |
| Report review | `?r=report&id=…` | Officer | [<img src="docs/screenshots/officer-report-review.png" width="220" alt="Report review">](docs/screenshots/officer-report-review.png) | Acknowledge or return a submitted report, with the documents and attempts beside it. |
| Docket a report | `?r=report&id=…` | Officer | [<img src="docs/screenshots/officer-report-acknowledged.png" width="220" alt="Docket a report">](docs/screenshots/officer-report-acknowledged.png) | An acknowledged report can be docketed: pick a case type to open a case. |
| Cases | `?r=cases` | Officer | [<img src="docs/screenshots/officer-cases.png" width="220" alt="Cases">](docs/screenshots/officer-cases.png) | All cases with docket number, type, stage, outcome, and report and activity counts. |
| Case overview | `?r=case&id=…` | Officer | [<img src="docs/screenshots/officer-case-overview.png" width="220" alt="Case overview">](docs/screenshots/officer-case-overview.png) | Case details and linked reports, plus the Close case form (an outcome and required notes). |
| Case activities | `?r=case&id=…&tab=activities` | Officer | [<img src="docs/screenshots/officer-case-activities.png" width="220" alt="Case activities">](docs/screenshots/officer-case-activities.png) | Record activities and correct them. A voided original shows beside its replacement. |
| Case (closed) | `?r=case&id=…` | Officer | [<img src="docs/screenshots/officer-case-closed.png" width="220" alt="Case (closed)">](docs/screenshots/officer-case-closed.png) | A closed case shows its outcome, notes, closing date and who closed it. Closing is final. |
| Case activities (closed) | `?r=case&id=…&tab=activities` | Officer | [<img src="docs/screenshots/officer-case-activities-closed.png" width="220" alt="Case activities (closed)">](docs/screenshots/officer-case-activities-closed.png) | Activities are frozen once the case is closed: the record and correct forms are replaced by a notice. |
| Case audit trail | `?r=case&id=…&tab=audit` | Officer | [<img src="docs/screenshots/officer-case-audit.png" width="220" alt="Case audit trail">](docs/screenshots/officer-case-audit.png) | Audit entries recorded against one case, newest first. |
| Audit trail | `?r=audit` | Officer | [<img src="docs/screenshots/officer-audit-trail.png" width="220" alt="Audit trail">](docs/screenshots/officer-audit-trail.png) | The latest audit rows across the system. The rows are append-only. |
| Handbook | `?r=handbook` | Both | [<img src="docs/screenshots/handbook.png" width="220" alt="Handbook">](docs/screenshots/handbook.png) | Static reference content for both roles. |

## Requirements

- PHP 8.5 with the `sqlsrv` and `pdo_sqlsrv` extensions
- A SQL Server instance you can create a database and login on

## Setup

### 1. Create the database

Run this once as an admin (in `sqlcmd` or SSMS), with a password of your
choice:

```sql
CREATE DATABASE aster_demo;
GO
CREATE LOGIN aster_demo WITH PASSWORD = '<your-password>', CHECK_POLICY = OFF;
GO
USE aster_demo;
GO
CREATE USER aster_demo FOR LOGIN aster_demo;
GO
ALTER ROLE db_owner ADD MEMBER aster_demo;
GO
```

To remove it later: `DROP DATABASE aster_demo; DROP LOGIN aster_demo;`

### 2. Set the password

```sh
export DEMO_DB_PASS='<your-password>'
```

`run.sh` defaults everything else. Override any of these if needed:

| Variable | Default |
|---|---|
| `DEMO_DB_HOST` | `localhost` (also accepts `host,port` or `host\instance`) |
| `DEMO_DB_NAME` | `aster_demo` |
| `DEMO_DB_USER` | `aster_demo` |
| `DEMO_PASSWORD` | `DemoOnly!ChangeMe` (the app sign-in password) |

If you run `bin/db.php` or the PHP server directly instead of through
`run.sh`, you need to export all four `DEMO_DB_*` variables yourself.

### 3. Run it

```sh
./run.sh --reset   # first time: sets up the database and seed data, then starts the server
./run.sh           # after that
```

Open http://127.0.0.1:8088 and sign in with one of:

| Email | Role |
|---|---|
| `student@aster.example` | Student (Jordan Lee) |
| `officer@aster.example` | Grievance office (Riley Chen) |

Both use the password `DemoOnly!ChangeMe` unless you set `DEMO_PASSWORD`.

Other options:

- `./run.sh --check` — confirm which database you're connected to
- `./run.sh --verify` — run the self-checks, then start the server

You can also call `php bin/db.php` with `--check`, `--apply`, `--seed` or
`--verify` directly.

## Project layout

```
bin/db.php            setup and verification script
sql/                  database setup and seed data
public/index.php      front controller (routes via ?r=...)
public/assets/        stylesheet and a small confirmation script
src/                  database access, auth, pages, actions and helpers
run.sh                launcher
```

## Database diagram

[Open in Mermaid Live](https://mermaid.live/edit#pako:eNq9WEuP4zYM_iuCz5NLgfawt0WL9rBAUWyxhwIDGIrFJNzYklePTNOZ-e8l_ZYtJYvOoD7FJiWRHz8-lOeiMgqKD6IA-wvKo5XNoxb0BAfWiZeX3c48i0o6KA9YgxMfhGlBu4SShdZYzxqdZqRhVhoWKsDLHaXHwsK3AI5ejMUjalk_FndX9BtvVixc2CyrUZ8HU8aP7NPLqFO6sG_QOTSa1U8y7_5KtXvz0d6RRnyMMlVoQHc2VUZ7iTeAjrRDWxup8nBGyheweEC4bdW81IIPVo_w8m9Q4gn9aRWMzKLh1zYKC2rJyuMFPUIE71rUefSSWOFCSxaAApfjbqROHDE2CdZW92IwqSmDQl8SoLbXIwMOxjYuR7a1PoW3gg6W5ebP_Qs_e6avF6jEH5_mr_oibXWSVmjZQOIzNBJr8WWxQkkPHhvoReUQe1VKn1jeSueeCJuEyJoaiADOB0VeUHoJczgg-TCyoDeaLHY9ghB_boLzJe2kj1DeOgYaaPZgS2_OoBNuVBboZ2z_JAytioSvI7yLgNzF2DWyrvk75cwZfHkFsmsJ6ULm4FskmvwY5DqwM6RC0FWmaQNZJz7-9nn38-4vena_d88SwmkHf21TEXZeHpPfQ9NIe02AwvV6Bdjg-CDZX8Wvn94N6rGCfj_OFg5pkFmQRZiEYIGyKIHu57voMhM11AkJsQT1sSScfXDM-K6E084PYqx-D0JWZ22ealBHUHECHHvDGQNiMad1SX4n8Z123iBM3lfIeVbyW8LISd7WsoJkfbBWxlk4ZzmYtoYS9cXUF1CrozlLVGlSuTc01ySXJlmOTWNDLoemnqHkVmu14eTGWrXUZolV6uC8-Vul1bGD3lRIslF9S9ZEXfhuAkVkW9szwXRGrYjGqKmlyZoLN3U_8tLTIUvqBo0EY8cq7hBWzLb0xTjdVshbhRocV_05J9LthQJEHYN7EO-6cWTOhxyH0hlzi_RTkeliVpmgfVxjvPEU9f3Vj8PD-wVznrneFspYuAjLnZA7PHJ558pYy57kPCrxLlThEmWrnyJv4D8pJOF33ljZtXd_StfsKcsy44sCT8Sk_RtsYMsP_AfWkeoPPskffvwpsV8_7VSSuU6AULsjrh4fxgm4K-lfuxMTaEyjUg6N5Cy14OowlGbkb6LWOF7_z8Qik90ycee582-imB5x5oKMlm8JJyob_SKaC4Xxp_W8OBjQ99Us0pPCOyK5nvW_F8psB4jSLzXQoa9X_UkM51-jftvZPUk8Npk5kOaTZIxcqPtm6PLNP-6Vcw-nqTzb--ZrVrb58XUp3WAHSa6Zs7hc0-uNEY7vXHfjOw8MVRWoQybdoLCY9Fg3udKr8H0pLcR0BlHb5WhHU_9w6CBD9R_IiG0plSJSuHS9pUvhBFvxIIoGLF0UFf8j1CH2WFDSEgMLvv4rOEgiF6fwKyvL4M2fV12R0NsA9KUPxvBP0vD59V-kDwhD) · source: [`docs/erd.mmd`](docs/erd.mmd)

```mermaid
erDiagram
    users ||--o{ case_files : opens
    users |o--o{ case_files : closes
    users ||--o{ reports : files
    users |o--o{ reports : receives
    users |o--o{ reports : "requests original"
    users |o--o{ reports : "receives original"
    case_files |o--o{ reports : links
    reports ||--|{ report_submissions : has
    users ||--o{ report_submissions : submits
    report_submissions ||--|{ report_documents : contains
    users ||--o{ report_documents : uploads
    users |o--o{ report_documents : verifies
    report_submissions ||--o{ report_returns : "returned with"
    users ||--o{ report_returns : returns
    case_files ||--o{ case_activities : has
    case_activities |o--o| case_activities : supersedes
    users ||--o{ case_activities : records
    users |o--o{ case_activities : voids
    users |o--o{ audit_entries : performs
    case_files |o--o{ audit_entries : concerns

    users {
        bigint id PK
        nvarchar name
        nvarchar email UK
        datetime email_verified_at
        nvarchar password
        nvarchar role "student or officer"
        bit is_active
        bit must_change_password
        nvarchar remember_token
        datetime created_at
        datetime updated_at
    }

    case_files {
        bigint id PK
        smallint docket_year UK
        int docket_seq UK
        nvarchar docket_number UK "computed AGR-C-YYYY-NNNNNN"
        nvarchar type
        nvarchar stage "received or closed"
        nvarchar summary
        datetime opened_at
        bigint opened_by FK
        nvarchar outcome "upheld, dismissed, resolved, withdrawn"
        nvarchar outcome_notes
        datetime closed_at
        bigint closed_by FK
        datetime created_at
        datetime updated_at
    }

    reports {
        bigint id PK
        smallint ref_year UK
        int ref_seq UK
        nvarchar reference UK "computed AGR-R-YYYY-NNNNNN"
        nvarchar channel
        nvarchar filing_status "submitted, returned, acknowledged"
        bigint reporter_user_id FK
        datetime submitted_at
        date incident_date
        nvarchar incident_place
        nvarchar narrative
        nvarchar people_involved
        date filed_on
        datetime received_at
        bigint received_by FK
        datetime original_requested_at
        bigint original_requested_by FK
        nvarchar original_request_note
        datetime original_received_at
        bigint original_received_by FK
        bigint case_file_id FK
        datetime created_at
        datetime updated_at
    }

    report_submissions {
        bigint id PK
        bigint report_id FK
        nvarchar kind "initial or correction"
        uniqueidentifier submission_token UK
        datetime readiness_acknowledged_at
        nvarchar notice_version
        bigint submitted_by FK
        datetime submitted_at
        nvarchar narrative
        smallint file_count
        int total_bytes
        datetime created_at
        datetime updated_at
    }

    report_documents {
        bigint id PK
        bigint report_id FK
        bigint report_submission_id FK
        nvarchar kind "signed_complaint or supporting"
        bigint uploaded_by FK
        datetime uploaded_at
        nvarchar storage_path UK
        nvarchar original_name
        nvarchar detected_mime
        bigint size_bytes
        char sha256
        nvarchar verification "pending, verified, rejected"
        bigint verified_by FK
        datetime verified_at
        datetime superseded_at
        datetime created_at
        datetime updated_at
    }

    report_returns {
        bigint id PK
        bigint report_id FK
        bigint report_submission_id FK
        nvarchar reason
        nvarchar explanation "required when reason is other"
        bigint returned_by FK
        datetime returned_at
        datetime created_at
        datetime updated_at
    }

    case_activities {
        bigint id PK
        bigint case_file_id FK
        nvarchar kind
        nvarchar title
        date activity_on
        time activity_time
        nvarchar status
        nvarchar result_notes
        nvarchar people_note
        bigint recorded_by FK
        bigint supersedes_id FK
        datetime voided_at
        bigint voided_by FK
        nvarchar void_reason
        datetime created_at
        datetime updated_at
    }

    audit_entries {
        bigint id PK
        datetime occurred_at
        bigint actor_user_id FK
        nvarchar actor_role
        nvarchar action
        nvarchar entity_type
        bigint entity_id
        bigint case_file_id FK
        nvarchar ip_address
        nvarchar detail
    }
```

## Design report

[`docs/detailed-design.md`](docs/detailed-design.md) is the detailed design
report: a data dictionary for every table, the input forms and their data
dictionary, the screen navigation and system composition diagrams, screen
descriptions, data and people requirements, and the source documents.

## Demo walkthrough

1. Sign in as the student. There's one acknowledged report already.
2. Submit a new report with a supporting document. Open it to see the audit
   trail.
3. Sign in as the officer and open the reports list.
4. Return the new report as *Incomplete complaint*.
5. As the student, correct and resubmit. The reference number stays the same
   and the old signed complaint is marked superseded.
6. As the officer, acknowledge it.
7. Docket it. A case opens and the report is linked to it.
8. On the case's Activities tab, record a hearing, then correct it. The
   original and its replacement show side by side.
9. Close the case from its Overview tab: pick an outcome and write the
   notes. Sign in as the student to see the outcome, date and notes on the
   report page. A closed case can't take new activities or corrections.
10. The Handbook page (`?r=handbook`) is static reference content.

`--verify` adds a report and a case each time it runs, so run
`./run.sh --reset` before presenting.

## Safety

- The app and `bin/db.php` only read settings from environment variables.
- Both refuse to connect to system databases or any database ending in
  `_production`.
- No real credentials are stored in the repo.

## Not included

This is a demo, not a production system. There's no real file upload (only
the file name and size are stored), no CSRF protection, no password reset, no
rate limiting, no notifications, no way to reopen a closed case, no automated
tests and no Docker setup. The
server only listens on `127.0.0.1`.

Aster University and everyone in the seed data are fictional.
