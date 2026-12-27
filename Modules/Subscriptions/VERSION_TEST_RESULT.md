# Version Test Result (SUB-MF-01, Member 2)

- Mã: SUB-FR-01, SUB-AC-01, SUB-RQ-CORE-01
- Môi trường: Docker, MySQL 8.0; dùng bảng gói và Model Plan tạm
- Trạng thái tích hợp: chưa chạy trên code đã gộp với Member 1
- Ngày chạy lại: (điền)

## Lịch sử phiên bản

| Ca kiểm thử | Mong đợi | Kết quả |
| --- | --- | --- |
| Đổi giá sau khi công bố | tạo version_no 2 | PASS |
| Bản cũ sau khi đổi giá | giữ giá 100000.01 | PASS |
| Sửa bản đã công bố | 409 | PASS |
| Xem lịch sử | 2 phiên bản | PASS |
| Xem chi tiết bản cũ | giá không đổi | PASS |
| Sửa nháp bằng revision cũ | 409 | PASS |
| Gửi lặp cùng idempotency_key | không tạo thêm | PASS |

## Hiệu lực

Bản 1 từ 2026-01-01T00:00:00Z, bản 2 từ 2027-06-01T07:00:00+07:00.

| Thời điểm hỏi | Mong đợi | Kết quả |
| --- | --- | --- |
| 2025-01-01 | 404, chưa có bản hiệu lực | PASS |
| 2027-01-01 | bản 1 | PASS |
| 2027-06-01T00:00:00Z (đúng mốc) | bản 2 | PASS |

Chưa test: mốc effective_to, bản retired, múi giờ khác ngoài +07:00.

## Output verify_versions.php

```text
PASS  thieu gia van luu draft (201)
PASS  gui lap khong tao them (200)
PASS  sua nhap, lam tron HALF_UP, tang revision
PASS  revision cu bi tu choi (409)
PASS  chu ky sai bi tu choi (422)
PASS  thieu dieu kien thu phi thi giu nhap (422)
PASS  di dung luong trang thai
PASS  ban da cong bo khong sua duoc (409)
PASS  doi gia tao version_no 2
PASS  ban cu giu nguyen gia
PASS  truoc ngay ban 2 hieu luc thi dung ban 1
PASS  tu dung moc hieu luc thi dung ban 2
PASS  chua co ban hieu luc (404)
PASS  xem chi tiet ban cu (200)
PASS  quyen view xem duoc lich su (200)
PASS  quyen view khong tao duoc (403)
PASS  khong co quyen (403)
TAT CA DAT
```

## Output verify_relations.php (quan hệ dữ liệu)

```text
(dán kết quả sau khi chạy)
```

## Kết luận
Các ca lịch sử phiên bản và hiệu lực ở trên đạt trên máy cá nhân. Cần chạy lại sau khi tích hợp.
