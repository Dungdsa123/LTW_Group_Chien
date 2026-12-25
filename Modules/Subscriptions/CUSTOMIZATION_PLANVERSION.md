# Khai báo custom PlanVersion

- Mã: SUB-FR-01, SUB-MF-01, SUB-AC-01, SUB-RQ-CORE-01
- Phạm vi: tạo phiên bản, sửa nháp, lịch sử, khóa phiên bản đã trình duyệt/hiệu lực
- Chưa làm: trình duyệt/công bố, audit sub_audits, giao diện Blade, lọc theo đơn vị
- Route (web.php): GET, POST /modules/subscriptions/api/plans/{plan}/versions; PATCH .../{version}
- Quyền: access Subscriptions; xem cần subscriptions.plans.view; tạo/sửa cần subscriptions.plans.manage
- Bảng: sub_plan_versions, sub_plan_entitlements; phụ thuộc sub_plans
- Tiền: decimal(15,2), ROUND_HALF_UP; loại tiền VND
- Đồng thời: transaction + lock; idempotency_key khi tạo; revision khi sửa
- Seeder: PlanPermissionSeeder
- Test: Modules/Subscriptions/Tests/verify_versions.php
