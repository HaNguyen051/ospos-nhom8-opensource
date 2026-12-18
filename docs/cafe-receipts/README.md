# Cafe POS · Phiếu thanh toán có QR

## Phạm vi

Mỗi giao dịch bán hoàn tất được phát hành tối đa một phiếu QR. Mã công khai ngẫu nhiên dùng để tra phiếu. Bản chụp lưu các món, thời điểm và tổng thanh toán do OSPOS cung cấp. HMAC-SHA256 bảo vệ nội dung đã ký. Khi khách mở liên kết, trang xác thực chỉ trả mã phiếu, thời điểm phát hành và tổng tiền nếu hợp lệ.

Nhân viên có quyền bán hàng và `reports_sales` vào **Đơn hàng trong ngày → Phiếu có QR** hoặc đường dẫn `/cafe-receipts`. Nút phát hành nằm dưới mẫu phiếu Cafe POS. Bản chụp tạm gắn với tài khoản và giao dịch, hết hạn sau 10 phút. Hãy mở lại giao dịch nếu đã hết hạn.

## Cấu hình của từng máy

1. Sao lưu cơ sở dữ liệu và ảnh tải lên. Xác nhận đang trỏ đến đúng máy chủ và đúng dự án. Dùng cơ sở dữ liệu thử cho lần kiểm tra đầu tiên.
2. Nếu triển khai mới, tạo một khóa ngẫu nhiên bằng lệnh bên dưới và đặt 64 ký tự hex nhận được vào biến `CAFE_RECEIPT_SIGNING_KEY` trong tệp `.env` tại máy chạy ứng dụng. Không đưa khóa lên Git. Nếu cơ sở dữ liệu đã có phiếu, dùng lại đúng khóa cũ. Các máy chủ dùng chung cơ sở dữ liệu cần cùng khóa. Mất khóa sẽ làm phiếu cũ không xác thực được.
3. Kiểm tra các migration đang chờ rồi chạy migration trong môi trường ứng dụng đã nạp mã mới. Migration `20261209010000_CreateCafeReceiptTables` tạo `cafe_receipts` và `cafe_receipt_events` theo tiền tố OSPOS. Nó hỗ trợ hai bảng tương thích đã có từ bản thử. Khi rollback, hai bảng được giữ lại để bảo toàn phiếu và lịch sử.
4. Chọn **Cấu hình → Biên lai → Mẫu phiếu thanh toán** và đặt **Mã tiền tệ** thành `VND` nếu quán dùng đồng Việt Nam. Mẫu dùng tiền nguyên đồng. Khi chưa có khóa đúng định dạng, hai nút quản lý QR được ẩn.

Tạo khóa cho cơ sở dữ liệu mới bằng PHP CLI.

```shell
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

Chỉ khi ứng dụng dùng thư mục mã nguồn hiện tại mới chạy trực tiếp ở thư mục có `spark`.

```shell
php spark migrate:status
php spark migrate
php spark routes
```

### Docker Compose trên máy phát triển

Tệp Docker mặc định dùng image dựng sẵn. Nếu nhóm dùng đúng cấu trúc `docker-compose.yml` của OSPOS, có thể nạp riêng các tệp QR bằng tệp bổ sung trong thư mục tài liệu. Chạy tại thư mục gốc của dự án đang dùng Docker. Giữ đúng tên dự án Compose cũ nếu trước đây có chỉ định `-p`. Không khởi động thêm một bộ container trên cổng 80 đang dùng. Nếu đã có các tệp Compose riêng của nhóm, hãy đối chiếu chúng trước khi dùng.

```shell
docker compose -f docker-compose.yml -f docs/cafe-receipts/compose.qr.yml config --quiet
docker compose -f docker-compose.yml -f docs/cafe-receipts/compose.qr.yml up -d
docker compose -f docker-compose.yml -f docs/cafe-receipts/compose.qr.yml exec ospos php spark migrate:status
```

Sau khi xem danh sách và sao lưu, nếu các migration đang chờ đều cần thiết, chạy lệnh sau. Với bản cài mới có thể khởi tạo bằng giao diện đăng nhập OSPOS.

```shell
docker compose -f docker-compose.yml -f docs/cafe-receipts/compose.qr.yml exec ospos php spark migrate
```

## Kiểm tra

- Chạy `php tests/CafeReceiptSignatureSmoke.php`. Khi đã cài phụ thuộc phát triển và cấu hình môi trường kiểm thử, chạy `composer test -- --filter CafeReceiptSignatureTest`.
- Mở phiếu của một giao dịch bán hoàn tất. Phát hành hai lần, kiểm tra cùng mã và chỉ có một phiếu cho giao dịch đó.
- Đối chiếu số tiền, mở liên kết QR bằng cửa sổ ẩn danh. Thay đổi một ký tự trong mã ngẫu nhiên phải báo không tìm thấy. Trang quản lý và trang in phải yêu cầu đăng nhập.
- Yêu cầu in lại rồi xem lịch sử. Nhật ký ghi nhận lần bấm nút, không xác nhận máy in đã in thành công.
- Phiếu xác nhận bản chụp lúc phát hành. Việc hủy hoặc hoàn tiền sau đó chưa tự thu hồi phiếu. Không dùng QR để xác nhận chuyển khoản. Trên localhost, thử bằng liên kết ở cùng máy. Điện thoại cần truy cập được địa chỉ ứng dụng.

Mã QR dùng thư viện kèm thông báo bản quyền trong `QR.txt` và `LICENSE-qrcode-terminal.txt`.
