# Database ERD

This diagram reflects the tables defined by the current Laravel migrations.

```mermaid
erDiagram
    USERS ||--o| BUSINESS_PROFILES : "owns"
    AGENCIES o|--o{ USERS : "has agency accounts"
    BUSINESS_PROFILES ||--o{ BUSINESS_PROFILE_AGENCY_USAGE : "reports"
    AGENCIES ||--o{ BUSINESS_PROFILE_AGENCY_USAGE : "is reported by"
    USERS ||..o{ NOTIFICATIONS : "receives (polymorphic)"

    USERS {
        bigint id PK
        string name
        string email UK
        timestamp email_verified_at "nullable"
        string password
        string remember_token "nullable"
        string role "default: user"
        string given_name "nullable"
        string last_name "nullable"
        string suffix "nullable"
        string business_name "nullable"
        string mobile_number "nullable, max 11"
        string province "nullable"
        string municipality "nullable"
        string barangay "nullable"
        decimal latitude "nullable, 10 7"
        decimal longitude "nullable, 10 7"
        string profile_picture_path "nullable"
        string profile_background_path "nullable"
        bigint agency_id FK "nullable, null on agency delete"
        timestamp agency_approved_at "nullable"
        timestamp agency_rejected_at "nullable"
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }

    BUSINESS_PROFILES {
        bigint id PK
        bigint user_id FK, UK
        string business_type
        unsignedSmallInteger established_year
        decimal total_assets "15 2"
        decimal annual_gross_sales "15 2"
        unsignedInteger employee_count
        string business_activity
        string business_activity_other "nullable"
        string main_market
        json key_challenges "nullable"
        string challenge_other "nullable"
        text product_service_updates "nullable"
        json production_inputs "nullable"
        string production_input_other "nullable"
        json documents
        timestamp privacy_notice_accepted_at "nullable"
        string privacy_notice_version "nullable, max 32"
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }

    AGENCIES {
        bigint id PK
        string name
        string category "max 24"
        text description "nullable"
        string website_url "nullable, max 2048"
        string logo_url "nullable, max 2048"
        boolean is_active "default: true"
        unsignedInteger display_order "default: 0"
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }

    BUSINESS_PROFILE_AGENCY_USAGE {
        bigint business_profile_id PK, FK
        bigint agency_id PK, FK
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }

    NOTIFICATIONS {
        uuid id PK
        string type
        string notifiable_type
        bigint notifiable_id
        text data
        timestamp read_at "nullable"
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }
```

## Relationship and constraint notes

- Each business profile belongs to exactly one user. A user can have zero or one business profile; deleting the user cascades to the profile.
- An agency account is a row in `users` with `agency_id` set. That foreign key is nullable and is set to `null` if the agency is deleted.
- `business_profile_agency_usage` is the composite-key junction table for the many-to-many relationship between business profiles and agencies. Deleting a profile cascades to its usage rows; deleting an agency with usage rows is restricted.
- `notifications.notifiable_type` and `notifiable_id` form a Laravel polymorphic reference, not a conventional foreign key. User notifications use the `User` model as their notifiable type.

## Framework tables

These migration-created tables have no application foreign-key relationships:

| Table | Key fields |
| --- | --- |
| `password_reset_tokens` | `email` (primary key), `token`, nullable `created_at` |
| `sessions` | `id` (primary key), nullable indexed `user_id`, `ip_address`, `user_agent`, `payload`, indexed `last_activity` |
| `cache` | `key` (primary key), `value`, indexed `expiration` |
| `cache_locks` | `key` (primary key), `owner`, indexed `expiration` |
| `jobs` | `id` (primary key), indexed `queue`, `payload`, `attempts`, `reserved_at`, `available_at`, `created_at` |
| `job_batches` | `id` (primary key), `name`, job counts, serialized IDs/options, lifecycle timestamps |
| `failed_jobs` | `id` (primary key), unique `uuid`, connection, queue, payload, exception, `failed_at` |
