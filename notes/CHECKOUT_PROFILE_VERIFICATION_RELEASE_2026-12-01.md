# Điều kiện hồ sơ trước khi mua VPS/Hosting

Ngày phát hành: 01/12/2026, múi giờ Việt Nam. Release thành công: `checkout-profile-20261201-93b4bd04`. Người dùng đã duyệt chính sách và cho phép cập nhật sau kiểm thử. Không commit/push.

## Chính sách đã triển khai

| Thông tin | Quy định |
|---|---|
| Họ tên | Bắt buộc, tối thiểu 2 ký tự. |
| Email | Hợp lệ và có bằng chứng xác minh gắn đúng địa chỉ email hiện tại. |
| Số điện thoại | Bắt buộc, kiểm định dạng; chưa phải xác minh số điện thoại bằng SMS. |
| CCCD | Không bắt buộc để mua; nếu tự bổ sung thì phải đúng định dạng 12 chữ số, kiểm trùng. Không phải KYC. |
| Địa chỉ liên hệ/thường trú | Không bắt buộc để mua; nếu bổ sung vẫn kiểm độ dài. Không xóa dữ liệu đã lưu. |

Đăng ký và trang khách tự chỉnh hồ sơ bỏ `required` khỏi CCCD/hai địa chỉ; backend tương ứng chấp nhận rỗng. Kiểm trùng CCCD bỏ qua chuỗi rỗng, không coi mọi khách chưa điền là trùng nhau.

Khách vẫn được xem catalog, báo giá và đọc lịch sử khi hồ sơ chưa đủ. Điều kiện chặn áp dụng khi tạo Order mới, Order từ Cart/Buy Now/mua trực tiếp, đặt trước và trước yêu cầu thanh toán mới bằng ví/QR. Luồng Hosting nội bộ cũ cũng được bổ sung kiểm tra; luồng VPS/Hosting live cũ sử dụng helper chung đã có.

Luồng gia hạn đang có không được thêm gate mới trong đợt này. Không đặt gate vào webhook, settlement, hoàn tiền hoặc đọc trạng thái đơn. Giao dịch QR đã tạo vẫn được tiếp nhận khi hồ sơ thay đổi sau đó; replay của Payment đã ghi nhận không trừ ví lần nữa.

## Xác minh email

Tái sử dụng `account_email_codes` và `account_email_code_limits`, không tạo hệ thống OTP thứ hai. Mã có hạn 10 phút, giới hạn gửi và số lần nhập, ràng buộc người dùng/phiên/phiên bản tài khoản/mục đích; chỉ lưu hash mã.

Trang `/customer/profile` có nhóm **Xác minh email**: gửi mã tới email tài khoản, nhập 6 số và xác nhận tại chỗ. Script có nhãn cho cơ chế chuyển menu tài khoản không tải lại trang.

Google callback mới chỉ ghi bằng chứng sau khi Google trả email đã xác minh và tài khoản khớp danh tính; không tự coi cờ `provider=google` cũ là bằng chứng. Google liên kết/đăng nhập vẫn giữ kiểm khóa tài khoản và 2FA. Việc xác nhận OTP khi sửa hồ sơ cũng xác minh email nếu email được giữ nguyên; OTP gửi tới email cũ không xác minh một email mới khác.

Admin không được xác minh thay chỉ bằng việc nhập email. Đổi email qua form hồ sơ quản trị hoặc luồng đổi email sẽ xóa dấu xác minh; hash cũng không còn khớp nếu địa chỉ bị thay ngoài các form này. Không tự điền bằng chứng cho tài khoản cũ.

## Database

Migration: `backend/migrations/20261201_checkout_profile_verification.sql`.

Thêm hai cột nullable vào `users`: `email_verified_hash CHAR(64)` và `email_verified_at DATETIME`. Không backfill, không UPDATE dữ liệu tài chính/hồ sơ hiện hữu. Không tạo thêm bảng, không nhập staging vào production. `database/schema.sql` đồng bộ schema tạo mới.

Migration thử lặp lại trên database tạm; kiểm kiểu cột, engine và backup DDL trước khi áp dụng production. Có giới hạn chờ khóa DDL 10 giây. Cột được thêm trong lần apply `checkout-profile-20261201-084817bf`; lần đó công cụ hậu kiểm CLI thiếu include `functions.php`, nên deployer tự khôi phục toàn bộ runtime cũ và giữ hai cột additive. Sau khi sửa công cụ, chạy lại dry-run/hậu kiểm staged READ ONLY và phát hành `checkout-profile-20261201-93b4bd04` thành công. Không sửa giao dịch để vượt bước kiểm tra.

## File runtime

| Nhóm | File |
|---|---|
| Chính sách và gate | `backend/services/profile.php`, `commerce.php`, `commerce_payment.php`, `commerce_preorder.php`, `hosting_demo.php`; `backend/controllers/client/commerce.php` |
| OTP và email | `backend/services/email_codes.php`, `account_email.php`; `backend/controllers/client/updateinfo.php` |
| Google | `backend/services/google_link.php`; `backend/controllers/client/google.php` |
| Chỉnh hồ sơ quản trị | `backend/services/admin_profile.php`, `admin_user_security.php` |
| Đăng ký | `backend/controllers/client/register.php`; `frontend/pages/auth/register.php` |
| Giao diện khách | `frontend/pages/account/index.php`; mới `frontend/components/account-email-verification.php` |
| Liên kết bổ sung hồ sơ khi bị chặn | `frontend/public/assets/js/commerce.js`, `commerce-product.js`, `commerce-payment.js` |

Tổng 20 file runtime; không thay routes, config, API key, SePay webhook/bank cron, worker, provisioning adapter hoặc các file thống kê. Baseline các file đã đối chiếu source production, kể cả các thay đổi Google/hồ sơ được phát hành trước đó.

Kiểm thử mới: `tests/fixtures/checkout/profile-gate-checks.php`, `tests/profile-gate-browser.cjs`. Fixture chung thêm migration và bằng chứng email cho tài khoản tổng hợp, không áp dữ liệu test lên server. Các fixture onboarding/Google được cập nhật kỳ vọng theo chính sách mới.

## Kiểm thử và giới hạn

| Nhóm | Kết quả |
|---|---|
| Hồ sơ + OTP + browser | **23/23 đạt**: email chưa xác minh không tạo Order, không tin bằng chứng giả từ frontend, mã sai/khác người/tiêu thụ lại, giới hạn gửi; mua với CCCD/địa chỉ rỗng; chặn ví/QR/Cart/đặt trước/luồng cũ; replay đã trả; QR cũ vẫn settlement; tự sửa hồ sơ trống; giao diện sáng/tối 320/390/1440px và chuyển menu không reload. |
| Commerce go-live | **145/145 đạt**: đơn, thanh toán, cấp phát fixture, đặt cọc, stock, idempotency, quyền và bất biến tiền. |
| Payment suite | **59/59 đạt**. |
| Google/ticket HTTP | **12/12 đạt**, bao gồm không mất bước 2FA. |
| Quản trị hồ sơ | **27/27 đạt** sau thay đổi dấu xác minh. |
| OTP helper | **30/30 đạt**, gồm expiry, binding, attempts, race và transaction rollback. |
| Onboarding / settings / bảo mật quản trị | 14/14, 11/11, 12/12 đạt. |
| Ticket/Google/theme helper | **29/29 đạt**, schema fixture được thêm cột mới; Google linking ghi bằng chứng email nhưng giữ tiền/password/2FA. |
| Server | Dry-run/lint/hash; staged helper READ ONLY; hậu kiểm schema và chính sách; public `/`, `/login`, `/register`, `/home` và JS trả 200; API tài chính guest 401; file bảo vệ không đổi; 18 VPS + 6 Hosting giữ hết hàng. |

Không kiểm thử gửi OTP thật đến khách, chuyển tiền thật hoặc Google OAuth live trong đợt này. Không dùng phiên khách/admin production để tạo giao dịch hay sửa hồ sơ làm mẫu. Việc gửi OTP thực tế vẫn phụ thuộc SMTP đang cấu hình; SMTP lỗi không được coi là xác minh thành công.

Chưa có benchmark tải cao hoặc thử mọi tổ hợp thiết bị. Các vấn đề cũ ngoài phạm vi, gồm ca invitation review của workflow riêng, không được sửa kèm. Nhập CCCD chỉ kiểm định dạng, không xác minh danh tính; điện thoại chỉ kiểm định dạng, không xác minh quyền sở hữu.

## Backup và rollback

Artifact local: `C:/Users/Meow/.codex/private/vynx-checkout-profile-20261201/checkout-profile-20261201-93b4bd04/`.

Backup runtime server: `C:/Sites/VynxCloud-secrets/releases/checkout-profile-20261201-93b4bd04/backup/`.

DDL trước khi thêm cột: `C:/Sites/VynxCloud-secrets/releases/checkout-profile-20261201-084817bf/users-schema-before.sql`. Đây là bản sao cấu trúc bảng, không phải dump toàn bộ dữ liệu khách.

Nếu rollback: kiểm hash chống ghi đè phát hành mới, phục hồi 19 file cũ từ backup và gỡ component mới khi không còn phụ thuộc. Giữ hai cột additive cùng bằng chứng xác minh đã phát sinh; không DROP cột hoặc sửa dữ liệu tiền/hồ sơ để rollback. Không restart dịch vụ trong đợt triển khai.

## Kiểm tra nhanh cho người dùng

1. Vào Tài khoản → Thông tin tài khoản, kiểm tra trạng thái email.
2. Nếu chưa xác minh, yêu cầu mã tới email đang liên kết và nhập mã; không gửi mã vào chat.
3. Điền họ tên/số điện thoại hợp lệ. Có thể để trống CCCD và hai địa chỉ.
4. Thử mua trên môi trường kiểm thử: hồ sơ thiếu phải có thông báo và liên kết bổ sung, chưa bị trừ ví/tạo QR mới.
5. Trên web chính các gói hiện đang hết hàng; không bật có hàng hoặc tạo chuyển khoản chỉ để kiểm tra gate.
