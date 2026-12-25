# Version ERD & Rules (SUB-MF-01, PlanVersion)

```mermaid
erDiagram
    sub_plans ||--o{ sub_plan_versions : "có"
    sub_plan_versions ||--o{ sub_plan_entitlements : "gồm"
    sub_plans {
        bigint id PK
    }
    sub_plan_versions {
        bigint id PK
        bigint plan_id FK
        int version_no "unique cùng plan_id"
        string status "PHP Enum"
        decimal price "15,2 HALF_UP"
        string currency
        string billing_cycle "monthly, quarterly, yearly"
        datetime effective_from
        datetime effective_to
        text pause_policy
        text renewal_policy
        int revision
        string idempotency_key "unique cùng plan_id"
    }
    sub_plan_entitlements {
        bigint id PK
        bigint plan_version_id FK
        string code "unique cùng version"
        string name
        int limit_value "null = không giới hạn"
        string unit
    }
```

## Trạng thái
draft → pending_approval → approved → published → retired; pending_approval → rejected → draft.
Chỉ bản draft được sửa nội dung và quyền lợi.
