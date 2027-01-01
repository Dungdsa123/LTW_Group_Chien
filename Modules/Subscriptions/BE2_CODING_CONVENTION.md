# BE-2: Coding convention cho module mới (SUB2-01)

Rà soát bằng cách đọc code `main` tại commit `e98f1bb` (module Subscriptions và phần lõi). Đây là đề xuất, chờ nhóm thống nhất.

## 1. API Response

| Trường hợp | Định dạng | Hiện trạng |
| --- | --- | --- |
| Một bản ghi | `{ "data": {} }` | đa số đã theo |
| Danh sách | `{ "data": [], "meta": { current_page, per_page, total, last_page } }` | plans có `meta`, versions không phân trang |
| Lỗi nghiệp vụ | `{ "message", "error_code", "errors" }` | đang có 3 kiểu |
| Lỗi validation 422 | `{ "message", "errors" }` (mặc định Laravel) | giữ nguyên |

Ba kiểu lỗi đang có: `error_code` (PlanController, PlanVersionController), `code` (PlanCodeConflictException), chỉ `message` (`abort()` trong PlanApprovalService).

Đề xuất: lỗi nghiệp vụ là exception riêng có `render()`, controller không tự `try/catch`.

```php
class RevisionConflictException extends RuntimeException
{
    public function render()
    {
        return response()->json([
            'message' => 'Dữ liệu đã thay đổi, vui lòng tải lại.',
            'error_code' => 'REVISION_CONFLICT',
            'errors' => (object) [],
        ], 409);
    }
}
```

Mã trạng thái: 200 đạt hoặc gửi lặp, 201 tạo mới, 401 chưa đăng nhập, 403 thiếu quyền, 404 không thấy hoặc module tắt, 409 xung đột revision/trạng thái, 422 sai dữ liệu hoặc idempotency.

## 2. Middleware và phân quyền

- Route web: lõi tự bọc `web` và `module.active:<Module>` (`app/Providers/ModuleServiceProvider.php`).
- Route của module khai thêm `auth`, `can:access <Module>`, và quyền thao tác `<module>.<đối tượng>.view|manage|approve`.
- `Gate::before` cho Super Admin qua mọi quyền (`AppServiceProvider`), nên test 403 phải dùng user thường.
- Quyền tạo bằng seeder của module, không tự cấp cho user.
- `Routes/api.php` (Sanctum) phải được Provider nạp. Hiện 3 route Plan khai cả ở `web.php` và `api.php`: chỉ giữ `api.php` khi thật sự có client dùng token.

```php
Route::post('{plan}/versions', [PlanVersionController::class, 'store'])
    ->whereNumber('plan')
    ->middleware('can:subscriptions.plans.manage');
```

## 3. FormRequest

- Mỗi thao tác ghi có một FormRequest, tên `<Hành động><Đối tượng>Request`.
- Quyền kiểm ở route; `authorize()` trả `true`, chỉ dùng khi cần kiểm quyền theo bản ghi. (Hiện StorePlanRequest kiểm quyền, các request khác trả `true`.)
- Controller chỉ dùng `$request->validated()`.
- Tên trường thống nhất: `expected_revision`, `idempotency_key` (hiện có cả `request_key`), tối đa 100 ký tự.
- Tiền: `decimal:0,2` thay cho `numeric`.
- Giá trị cố định lấy từ Enum: `Rule::enum(BillingCycle::class)`.
- Chuẩn hóa (`trim`, viết hoa) trong `prepareForValidation()`.

## 4. Lỗi và điểm lệch cần xử lý

1. Lỗi: `RejectPlanVersionRequest` khai `revision`, nhưng `PlanApprovalController::reject` đọc `expected_revision`. Trường này không có trong `validated()`, nên reject sẽ lỗi 500. Người phụ trách approval cần sửa.
2. Tạo phiên bản: kiểm `request_key` nằm ngoài transaction và `nextVersionNo` không khóa gói. Hai request đồng thời có thể đụng unique.
3. Gửi lại cùng `request_key` với nội dung khác vẫn trả bản cũ.
4. Bất biến phiên bản chỉ chặn trong Service, Model `SubPlanVersion` không có chốt chặn.

Các mục trên rút ra từ đọc code, chưa chạy thử.

## Checklist PR

- [ ] Response và lỗi đúng mục 1
- [ ] Route có đủ middleware, có test 403
- [ ] Thao tác ghi có FormRequest
- [ ] Ghi dữ liệu trong `DB::transaction()`
