# Entity relationship diagram (keys only)

Same diagram as [`erd.md`](erd.md), showing only primary keys (PK), foreign keys (FK) and unique keys (UK). The source is in [`erd-keys.mmd`](erd-keys.mmd).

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
        nvarchar email UK
    }

    case_files {
        bigint id PK
        smallint docket_year UK
        int docket_seq UK
        nvarchar docket_number UK
        bigint opened_by FK
        bigint closed_by FK
    }

    reports {
        bigint id PK
        smallint ref_year UK
        int ref_seq UK
        nvarchar reference UK
        bigint reporter_user_id FK
        bigint received_by FK
        bigint original_requested_by FK
        bigint original_received_by FK
        bigint case_file_id FK
    }

    report_submissions {
        bigint id PK
        bigint report_id FK
        uniqueidentifier submission_token UK
        bigint submitted_by FK
    }

    report_documents {
        bigint id PK
        bigint report_id FK
        bigint report_submission_id FK
        bigint uploaded_by FK
        nvarchar storage_path UK
        bigint verified_by FK
    }

    report_returns {
        bigint id PK
        bigint report_id FK
        bigint report_submission_id FK
        bigint returned_by FK
    }

    case_activities {
        bigint id PK
        bigint case_file_id FK
        bigint recorded_by FK
        bigint supersedes_id FK
        bigint voided_by FK
    }

    audit_entries {
        bigint id PK
        bigint actor_user_id FK
        bigint case_file_id FK
    }
```
