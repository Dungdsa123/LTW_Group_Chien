# API Contract: Hợp đồng đăng ký (SUB-MF-02, BE-2)

Truy vết: SUB-FR-02, SUB-AC-02, SUB-RQ-CORE-02, BR-01..BR-06. Bản đề xuất, chưa có route và controller.

Prefix: `/modules/subscriptions/api` (web.php, session + CSRF). Middleware: `auth`, `can:access Subscriptions`.

| Method | URL | Quyền | Thành công |
| --- | --- | --- | --- |
| POST | /contracts | subscriptions.contracts.create | 201, gửi lặp 200 |
| POST | /contracts/{id}/confirm | subscriptions.contracts.confirm | 200 |
| POST | /contracts/{id}/activate | subscriptions.contracts.activate | 200 |
| GET | /contracts/{id} | subscriptions.contracts.view | 200 |

## Header
`Idempotency-Key` (bắt buộc với 3 lệnh POST, tối đa 100 ký tự).
Cùng key, cùng nội dung: trả kết quả cũ (200). Cùng key, khác nội dung: 422.

## Request

### POST /contracts
```json
{ "customer_id": 12, "plan_id": 1, "plan_version_id": 3,
  "start_date": "2027-01-10", "end_date": "2028-01-09" }
```
`end_date` không bắt buộc. Giá, tiền tệ, chu kỳ, quyền lợi do server chụp từ phiên bản (BR-02); client gửi lên bị 422.

### POST /contracts/{id}/confirm
```json
{ "expected_revision": 1, "confirmation_reference": "BB-2027-001", "confirmation_note": null }
```

### POST /contracts/{id}/activate
```json
{ "expected_revision": 2, "payment_reference": "PT-0001" }
```
Chưa xác minh được khoản thu đầu: hợp đồng ở `pending_activation`, không cấp quyền lợi (BR-04).
`payment_reference` chỉ là mã tham chiếu, server phải tự đối soát, không coi là bằng chứng đã thu.

## Response
```json
{ "data": { "id": 7, "status": "draft", "revision": 1, "customer_id": 12,
  "plan_id": 1, "plan_version_id": 3, "start_date": "2027-01-10", "end_date": "2028-01-09",
  "price": "199000.00", "currency": "VND", "billing_cycle": "month", "entitlements": [] } }
```

Trạng thái: `draft` → `confirmed` → (`pending_activation`) → `active`.

## Lỗi
`{ "message", "error_code", "errors" }`; riêng validation dùng mặc định Laravel `{ "message", "errors" }`.

| HTTP | Khi nào |
| --- | --- |
| 401 | chưa đăng nhập |
| 403 | thiếu quyền, không phải hợp đồng của mình, tự kích hoạt hợp đồng mình tạo khi chưa thu |
| 404 | không thấy hợp đồng hoặc module tắt |
| 409 | sai trạng thái hoặc lệch revision (BR-03) |
| 422 | dữ liệu sai, gói không hiệu lực (BR-01), key dùng cho nội dung khác |

## Cần chốt
- Bảng và Model hợp đồng (đề xuất `sub_subscriptions`, `SubSubscription`) với `customer_user_id`, `created_by`, `first_payment_confirmed_at`.
- Bảng khách hàng nào cho `customer_id`; repo chưa có. Service phải kiểm khách đã xác minh và Customer chỉ tạo cho chính mình.
- Tên role khách hàng (đang giả định `Customer`).
- Callback thanh toán: cách xác thực chữ ký. Chưa thiết kế ở đây.
- BR-05 gọi khóa tạo là `request_key`; API dùng header Idempotency-Key, server lưu vào `request_key`.
