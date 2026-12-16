# Entity relationship diagram

[Open in Mermaid Live](https://mermaid.live/edit#pako:eNq9WEuP4zYM_iuCz5NLgfawt0WL9rBAUWyxhwIDGIrFJNzYklePTNOZ-e8l_ZYtJYvOoD7FJiWRHz8-lOeiMgqKD6IA-wvKo5XNoxb0BAfWiZeX3c48i0o6KA9YgxMfhGlBu4SShdZYzxqdZqRhVhoWKsDLHaXHwsK3AI5ejMUjalk_FndX9BtvVixc2CyrUZ8HU8aP7NPLqFO6sG_QOTSa1U8y7_5KtXvz0d6RRnyMMlVoQHc2VUZ7iTeAjrRDWxup8nBGyheweEC4bdW81IIPVo_w8m9Q4gn9aRWMzKLh1zYKC2rJyuMFPUIE71rUefSSWOFCSxaAApfjbqROHDE2CdZW92IwqSmDQl8SoLbXIwMOxjYuR7a1PoW3gg6W5ebP_Qs_e6avF6jEH5_mr_oibXWSVmjZQOIzNBJr8WWxQkkPHhvoReUQe1VKn1jeSueeCJuEyJoaiADOB0VeUHoJczgg-TCyoDeaLHY9ghB_boLzJe2kj1DeOgYaaPZgS2_OoBNuVBboZ2z_JAytioSvI7yLgNzF2DWyrvk75cwZfHkFsmsJ6ULm4FskmvwY5DqwM6RC0FWmaQNZJz7-9nn38-4vena_d88SwmkHf21TEXZeHpPfQ9NIe02AwvV6Bdjg-CDZX8Wvn94N6rGCfj_OFg5pkFmQRZiEYIGyKIHu57voMhM11AkJsQT1sSScfXDM-K6E084PYqx-D0JWZ22ealBHUHECHHvDGQNiMad1SX4n8Z123iBM3lfIeVbyW8LISd7WsoJkfbBWxlk4ZzmYtoYS9cXUF1CrozlLVGlSuTc01ySXJlmOTWNDLoemnqHkVmu14eTGWrXUZolV6uC8-Vul1bGD3lRIslF9S9ZEXfhuAkVkW9szwXRGrYjGqKmlyZoLN3U_8tLTIUvqBo0EY8cq7hBWzLb0xTjdVshbhRocV_05J9LthQJEHYN7EO-6cWTOhxyH0hlzi_RTkeliVpmgfVxjvPEU9f3Vj8PD-wVznrneFspYuAjLnZA7PHJ558pYy57kPCrxLlThEmWrnyJv4D8pJOF33ljZtXd_StfsKcsy44sCT8Sk_RtsYMsP_AfWkeoPPskffvwpsV8_7VSSuU6AULsjrh4fxgm4K-lfuxMTaEyjUg6N5Cy14OowlGbkb6LWOF7_z8Qik90ycee582-imB5x5oKMlm8JJyob_SKaC4Xxp_W8OBjQ99Us0pPCOyK5nvW_F8psB4jSLzXQoa9X_UkM51-jftvZPUk8Npk5kOaTZIxcqPtm6PLNP-6Vcw-nqTzb--ZrVrb58XUp3WAHSa6Zs7hc0-uNEY7vXHfjOw8MVRWoQybdoLCY9Fg3udKr8H0pLcR0BlHb5WhHU_9w6CBD9R_IiG0plSJSuHS9pUvhBFvxIIoGLF0UFf8j1CH2WFDSEgMLvv4rOEgiF6fwKyvL4M2fV12R0NsA9KUPxvBP0vD59V-kDwhD)

The source is in [`erd.mmd`](erd.mmd).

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
