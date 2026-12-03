# Database Schema — Entity Relationship Diagram

This diagram reflects the schema implemented in Prompt 2. Bilingual columns (`*_bn` / `*_en`), timestamps, and soft-delete columns are omitted from the diagram for readability — see the migrations in `database/migrations/` for the full column list.

```mermaid
erDiagram
    USERS ||--o| MEMBER_PROFILES : "has one"
    USERS ||--o{ DONATIONS : "makes (nullable, guest allowed)"
    USERS ||--o{ MEMBER_APPLICATIONS : "reviews / created from"
    USERS ||--o{ MEMBERSHIP_REVIEW_LOGS : "reviews"
    USERS ||--o{ PROGRAMS : "authors (created/submitted/reviewed/published)"
    USERS ||--o{ NEWS_POSTS : "authors (created/submitted/reviewed/published)"
    USERS ||--o{ CONTENT_REVIEW_LOGS : "reviews"
    USERS ||--o{ CONTACT_MESSAGES : "handles"
    USERS ||--o{ MEDIA_FILES : "uploads"
    USERS ||--o{ AUDIT_LOGS : "causes"
    USERS ||--o{ PAGES : "creates/updates"
    USERS ||--o{ DONATION_RECEIPTS : "generates"

    MEMBER_APPLICATIONS ||--o{ MEMBERSHIP_REVIEW_LOGS : "has"

    DONATION_CATEGORIES ||--o{ DONATIONS : "has"
    DONATION_CATEGORIES ||--o{ PROGRAMS : "optionally linked to"

    DONATIONS ||--o{ PAYMENT_TRANSACTIONS : "has"
    DONATIONS ||--o| DONATION_RECEIPTS : "has one"

    PROGRAM_CATEGORIES ||--o{ PROGRAMS : "has"
    PROGRAMS ||--o{ CONTENT_REVIEW_LOGS : "reviewable (polymorphic)"

    NEWS_CATEGORIES ||--o{ NEWS_POSTS : "has"
    NEWS_POSTS ||--o{ CONTENT_REVIEW_LOGS : "reviewable (polymorphic)"

    PROGRAMS ||--o{ MEDIA_FILES : "mediable (polymorphic)"
    NEWS_POSTS ||--o{ MEDIA_FILES : "mediable (polymorphic)"

    PROGRAMS ||--o{ AUDIT_LOGS : "auditable (polymorphic)"
    NEWS_POSTS ||--o{ AUDIT_LOGS : "auditable (polymorphic)"
    DONATIONS ||--o{ AUDIT_LOGS : "auditable (polymorphic)"

    USERS {
        bigint id PK
        string member_code UK "nullable"
        string name
        string phone UK
        string email UK "nullable"
        string password
        string status
        string preferred_locale
        boolean must_change_password
    }

    MEMBER_APPLICATIONS {
        bigint id PK
        string application_number UK
        string phone
        string email
        string password "hashed, cleared after approval"
        string status
        bigint reviewed_by FK
        bigint created_user_id FK
    }

    MEMBER_PROFILES {
        bigint id PK
        bigint user_id FK "UK"
    }

    MEMBERSHIP_REVIEW_LOGS {
        bigint id PK
        bigint member_application_id FK
        bigint reviewed_by FK
        string action
    }

    DONATION_CATEGORIES {
        bigint id PK
        string slug UK
        string category_type
        decimal minimum_amount
        boolean accepts_zakat
        boolean accepts_public_donations
    }

    DONATIONS {
        bigint id PK
        string donation_number UK
        bigint user_id FK "nullable, guest support"
        bigint donation_category_id FK
        decimal amount "not float"
        char currency
        string source "public|member"
        string status
    }

    PAYMENT_TRANSACTIONS {
        bigint id PK
        bigint donation_id FK
        string gateway "bkash"
        string merchant_invoice_number UK
        decimal amount "not float"
        string status
    }

    DONATION_RECEIPTS {
        bigint id PK
        bigint donation_id FK "UK"
        string receipt_number UK
    }

    PROGRAM_CATEGORIES {
        bigint id PK
        string slug UK
    }

    PROGRAMS {
        bigint id PK
        bigint program_category_id FK "nullable"
        bigint donation_category_id FK "nullable, optional link"
        string slug UK
        string status "draft|pending_review|published|rejected|archived"
        bigint created_by FK
        bigint submitted_by FK
        bigint reviewed_by FK
        bigint published_by FK
    }

    NEWS_CATEGORIES {
        bigint id PK
        string slug UK
    }

    NEWS_POSTS {
        bigint id PK
        bigint news_category_id FK "nullable"
        string slug UK
        string status "draft|pending_review|published|rejected|archived"
        bigint created_by FK
        bigint submitted_by FK
        bigint reviewed_by FK
        bigint published_by FK
    }

    CONTENT_REVIEW_LOGS {
        bigint id PK
        string reviewable_type
        bigint reviewable_id
        bigint reviewed_by FK
        string action
    }

    PAGES {
        bigint id PK
        string slug UK
        string status "draft|published"
        bigint created_by FK "nullable"
        bigint updated_by FK "nullable"
    }

    CONTACT_MESSAGES {
        bigint id PK
        string status "new|read|replied|archived"
        bigint handled_by FK "nullable"
    }

    MEDIA_FILES {
        bigint id PK
        string mediable_type "nullable"
        bigint mediable_id "nullable"
        string type "image|document|video|other"
        bigint uploaded_by FK "nullable"
    }

    SITE_SETTINGS {
        bigint id PK
        string key UK
        text value
    }

    IMPACT_STATISTICS {
        bigint id PK
        string value
        boolean is_active
    }

    AUDIT_LOGS {
        bigint id PK
        bigint user_id FK "nullable, causer"
        string action
        string auditable_type "nullable"
        bigint auditable_id "nullable"
    }
```

## Notes

- **Money**: all amounts use `decimal(12,2)`; currency is a fixed `char(3)` defaulting to `BDT`. No floating-point columns are used anywhere in the schema.
- **Guest vs. member donations**: `donations.user_id` is nullable — guest checkouts have no `user_id`; `donations.source` (`public`/`member`) records which flow created the row regardless of whether a user ended up attached.
- **Workflow statuses**: `member_applications.status`, `programs.status` / `news_posts.status` (shared `ContentStatus` enum), `payment_transactions.status`, `donations.status`, `contact_messages.status`, and `pages.status` are all backed PHP enums, not free-text strings.
- **Audit trail**: `membership_review_logs` and `content_review_logs` capture every review action with a reviewer and timestamp; `audit_logs` is a general-purpose polymorphic log for broader accountability tracking and is intentionally immutable (no `updated_at`).
