# Version ERD & Rules (SUB-MF-01, Member 2)

Bản đề xuất ngày 1, chờ Leader duyệt.

## ERD

```mermaid
erDiagram
    sub_plans ||--o{ sub_plan_versions : "có"
    sub_plan_versions ||--o{ sub_plan_entitlements : "gồm"

    sub_plans {
        bigint id PK "Member 1 sở hữu"
    }
    sub_plan_versions {
        bigint id PK
        bigint plan_id FK
        int version "unique cùng plan_id"
        string status "PHP Enum, không dùng DB ENUM"
        decimal price "15,2 nullable khi draft"
        string currency "VND"
        string billing_unit "day, month, year"
        int billing_interval
        text renewal_terms
        text pause_policy
        datetime valid_from
        datetime valid_to "null = chưa có hạn"
        string change_reason
        string request_key "unique cùng plan_id"
        string request_hash
        bigint created_by
        bigint updated_by
        datetime created_at
        datetime updated_at
    }
    sub_plan_entitlements {
        bigint id PK
        bigint plan_version_id FK
        string code "unique cùng plan_version_id"
        string name
        int limit_value "null = không giới hạn"
        string unit
    }
```

## Thứ tự migration
1. sub_plans (Member 1)
2. sub_plan_versions
3. sub_plan_entitlements

## Quy tắc bất biến lịch sử
1. Chỉ phiên bản draft được sửa nội dung và quyền lợi.
2. pending_approval, approved: chỉ được đổi trạng thái theo luồng duyệt.
3. published: không sửa, không xóa.
4. rejected: giữ nguyên; muốn làm lại thì tạo phiên bản mới.
5. Đổi giá hoặc nội dung: tạo version = lớn nhất + 1, có transaction và lock gói.
6. Thiếu price, currency, billing_unit, billing_interval hoặc valid_from: giữ draft, không cho gửi duyệt.

## Quy tắc hiệu lực (đề xuất, chưa chốt)
- Khoảng hiệu lực [valid_from, valid_to): tính cả mốc đầu, không tính mốc cuối.
- Tại thời điểm t, lấy bản published còn hiệu lực có valid_from mới nhất.
- Công bố bản mới không sửa valid_to của bản cũ.

## Câu hỏi mở
- valid_from, valid_to theo đề xuất trên được không?
- Bảng gói: Leader ghi sub_plans, PLAN_DESIGN.md ghi plans; cần thống nhất.
- Gói có phạm vi theo doanh nghiệp/đơn vị không?
