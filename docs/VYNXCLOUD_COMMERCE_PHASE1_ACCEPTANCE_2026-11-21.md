# Nghiệm thu VYNXCLOUD Commerce Giai đoạn 1

**Trạng thái: chờ người dùng nghiệm thu, chưa được phê duyệt phát hành.** Không lập kế hoạch Giai đoạn 2 trong lượt này. Phạm vi chỉ VPS và Hosting; không bán Domain.

**Cập nhật phê duyệt 21/11/2026:** người dùng đã yêu cầu commit/deploy và xác nhận thêm 7 bảng, bật Phase 1 trên web chính. Checklist dưới đây giữ làm hồ sơ nghiệm thu; các dòng “không commit/deploy” mô tả giới hạn của lượt chuẩn bị trước phê duyệt này. Không bật thanh toán/cấp phát cho Order và không bắt đầu Phase 2.

## 1. Môi trường phải dùng

| Nội dung | Giá trị đã xác minh |
|---|---|
| Preview đang giữ nguyên | `http://127.0.0.1:54969/login` |
| Khách fixture | `checkout-demo-9` |
| Admin fixture | `checkout-demo-8` |
| Mật khẩu riêng cho tài khoản thử | `Test-only-login-123!` |
| DB của preview | `vynx_test_http_bc08ebbb4559a6be`, riêng hoàn toàn với staging trình bày/production |
| Feature flag preview | `commerce_phase1_enabled=1`, đã đọc trực tiếp đúng option trong DB preview |
| Mặc định của source | Tắt khi option không bằng chuỗi `1` |
| Flag staging/production thực tế | **Chưa xác minh trong lượt này**, không truy cập hoặc đổi để suy đoán |
| Source | `C:/Users/Meow/.codex/visualizations/2026/10/26/vynx-catalog-release` |
| Nhánh / commit nền | `codex/vynx-catalog-release-20261026` / `a04612675e3e88f6b3ef0bf94e3c7644f0a0f9b5` |

Đây là bản sao runtime và database fixture. Giữ nguyên tài khoản, giỏ và đơn người dùng đang thử trên preview; không seed đè hoặc reset DB này. Các test có thay đổi giỏ/đơn chạy trong DB ngẫu nhiên khác và tự dọn khi kết thúc.

Không commit, push, deploy; không chạy migration hoặc sửa tài khoản/số dư/dịch vụ ở staging trình bày hay production. Cập nhật file trong preview local không restart server và không thay database.

## 2. Những thay đổi theo phản hồi giao diện

| Phản hồi | Đã điều chỉnh |
|---|---|
| Khó phân biệt sản phẩm trong giỏ | Mỗi dòng là một khung viền riêng, có số thứ tự, loại VPS/Hosting, tên, cấu hình tóm tắt và giá |
| Lưu/Xóa bị reload, giật trang | AJAX cập nhật tại chỗ; giữ node giao diện, vị trí cuộn khi lưu, checkbox chính sách, phần cấu hình đang mở và bản nháp ở dòng khác |
| Chỉ mua vài món trong giỏ | Checkbox từng dòng, Chọn tất cả/mixed; tổng chỉ tính dòng chọn; backend tạo Order và xóa khỏi giỏ đúng những dòng đó |
| Món không chọn bị unknown | Không chặn món available đã chọn. Mọi món **được chọn** vẫn phải available, không bỏ qua kiểm tra giá hoặc nguồn cấp |
| Order khác giao diện tài khoản | Dùng `vynx-page account-page`, sidebar và token màu chung; không tô toàn bộ nội dung mỗi đơn thành màu liên kết |
| Giá kỳ dài có thể dư 1đ | Giữ đúng thứ tự tính của luồng mua cũ trước `ceil`, thêm test 12 tháng. Không sửa ngược snapshot đơn đã tạo |

Thao tác vẫn cần server xác nhận, không cam kết thời gian mạng bằng 0. Không có reload/trang trắng khi lưu hoặc xóa giỏ; có trạng thái đang xử lý, khóa chống bấm lặp và phản hồi ngay tại dòng. Chuyển sang chi tiết sau khi tạo Order thành công vẫn là chuyển trang có chủ đích.

## 3. Khách hàng nghiệm thu theo 5 bước

Dự kiến **12 phút**. Chỉ bấm Thêm vào giỏ / Đặt ngay và **Tạo đơn hàng** của Commerce. Nút Thanh toán bằng ví/mua trực tiếp là workflow cũ, không nằm trong bài thử tạo đơn chưa thanh toán này.

1. **Đăng nhập và xem catalog:** dùng tài khoản khách, mở VPS và Hosting. Kiểm tra tên gói, chu kỳ, cấu hình, loại sản phẩm. Với Hosting nhập domain khách đã sở hữu; hệ thống không đăng ký domain mới.
2. **Giỏ nhiều sản phẩm:** thêm hai VPS khác chu kỳ/cấu hình và một Hosting. Sửa số lượng VPS, mở cấu hình, lưu; nhập bản nháp ở dòng khác rồi lưu dòng đầu để kiểm bản nháp không mất. Xóa một dòng và kiểm không tải lại document hoặc nhảy lên đầu trang.
3. **Chọn món cần đặt:** bỏ chọn tất cả, chọn riêng một hoặc hai dòng. Kiểm tổng giảm đúng, dòng bỏ chọn vẫn ở giỏ. Chọn một gói chưa xác minh nguồn cấp phải thấy lý do chặn; bỏ chọn gói đó thì các món available còn lại có thể tạo đơn.
4. **Tạo đơn:** đồng ý chính sách, bấm Tạo đơn hàng. Chi tiết chỉ có các dòng được chọn, đúng cấu hình/giá/chu kỳ/số lượng; luôn Chưa thanh toán và Chưa bắt đầu cấp dịch vụ. Quay về giỏ: các dòng không chọn vẫn còn.
5. **Lịch sử và màn hình nhỏ:** mở Đơn hàng, mở lại chi tiết; đổi sáng/tối và thử mobile. Sidebar/màu chữ cùng phong cách các trang tài khoản, không cuộn ngang, không che nút. Không có thay đổi ví hoặc dịch vụ từ bước tạo Order.

## 4. Lộ trình kiểm tra của Admin

Dự kiến **8 phút**, dùng tài khoản admin fixture trong cửa sổ riêng để không làm mất phiên khách.

1. Mở `/cpanel/orders`, tìm đúng mã đơn khách vừa tạo và đối chiếu tài khoản, thời gian, tổng tiền. Mở chi tiết và so snapshot với cấu hình khách đã xác nhận.
2. Chọn **Ghi chú xử lý**, nhập một lý do không chứa bí mật rồi lưu. Kiểm lịch sử có sự kiện mới; lưu ý ghi chú này khách xem được.
3. Chọn **Xác nhận đơn, chưa thanh toán**, ghi lý do rồi lưu. Kết quả phải là Đã xác nhận; Payment vẫn unpaid, Fulfillment vẫn not_started. Không có thao tác Đánh dấu đã trả tiền hoặc Cấp máy ở Giai đoạn 1.
4. Với một đơn thử khác chưa thanh toán, chọn **Hủy đơn** và kiểm trạng thái/historical event. Không tiếp tục xác nhận đơn đã hủy/hết hạn. Không thử hủy một đơn khác mà không chắc đó là đơn fixture cần nghiệm thu.
5. Về danh sách, mở Danh sách chờ và kiểm đúng gói/tài khoản đã đăng ký. Hiện mới có ghi nhận và xem, chưa có worker thông báo/cấp dịch vụ. Đối chiếu ví và danh sách VPS/Hosting không tăng/giảm vì các thao tác Commerce.

## 5. Ma trận nghiệm thu và chứng cứ

| Trường hợp | Kết quả yêu cầu | Cách kiểm |
|---|---|---|
| Thêm/sửa/xóa | Nội dung/đếm/tổng đúng, không reload khi lưu/xóa | Browser + API thật |
| Chọn một phần | Order chỉ có món chọn, giữ phần còn lại | Service + HTTP + browser |
| Không chọn món nào | Tổng 0, không tạo Order | Service + browser |
| Chọn nhanh nhiều lần | Quote cuối khớp lựa chọn cuối; không dùng phản hồi cũ | Browser |
| Bản nháp ở dòng khác | Lưu/Xóa không ghi đè bản nháp, phần đang mở hoặc chính sách | Browser |
| Hết hàng / maintenance / unknown | Chặn nếu món đó được chọn, không thu tiền | Service + HTTP/fixture |
| Giá thay đổi | HTTP 409, yêu cầu báo giá mới, không tạo sai đơn | Service + HTTP |
| Giá 12 tháng | Không làm tròn dư 1đ so công thức legacy | HTTP/catalog thật trong fixture |
| Checkout trùng | Replay cùng Order, không tạo/xóa lặp | Service + HTTP |
| Hai tab sửa giỏ | Revision cũ bị 409; không ghi đè | Service |
| Truy cập Order khác chủ | 404; khách không vào Admin/API manage | HTTP + service |
| Giả ID dòng của giỏ khác | 404; không chọn, xóa hoặc mua dòng đó | Service + HTTP |
| Lỗi DB cuối transaction | Rollback Order/items/event và thao tác dọn giỏ | Service/MariaDB thật |
| Snapshot sau catalog đổi | Lịch sử đơn không đổi | Service |
| Ví / SePay / cấp dịch vụ | Các counter/trạng thái trước–sau không đổi | HTTP + browser fixture invariants |
| Giao diện | VPS, Hosting, Cart, Orders/Detail, Admin; sáng/tối và mobile | Playwright + xem ảnh thật |

Không bắt người dùng làm tay giả webhook, thay số dư hoặc thay trạng thái nguồn cấp trong DB chính để test âm. Hết hàng/maintenance/giá thay đổi/concurrency/rollback được test tự động bằng dữ liệu fixture tách riêng. Có thể đăng ký chờ gói nguồn cấp unknown trong preview để xem UI.

Kết quả bộ kiểm thử và đường dẫn screenshot được cập nhật ở báo cáo bàn giao. Bản đồ test chính: `tests/commerce.php`, `tests/checkout-http.php --demo --commerce-only --commerce-browser`, `tests/commerce-browser.cjs`. Smoke test đọc màn hình trên preview đang mở: `tests/commerce-preview-smoke.cjs` (chỉ chấp nhận loopback có health marker fixture; không bấm tạo/sửa/xóa giỏ/đơn).

### Kết quả chuẩn bị nghiệm thu đã xác minh

| Bộ kiểm tra | Kết quả |
|---|---|
| Service + database transaction/selection/security | **53/53 đạt** |
| HTTP/CLI + toàn bộ browser + invariant sau browser | **33/33 đạt**: 31 HTTP/CLI, 1 browser batch và 1 kiểm tra tài chính/tài nguyên sau browser |
| Hồi quy webhook/ví/hàng chờ cũ | **81/81 đạt**: 18 SePay security, 41 VPS checkout, 22 VPS order workflow; đều là fixture/mock, không gọi SePay thật |
| Smoke trên preview đang giữ | Khách và admin đăng nhập được; đọc VPS, Hosting, Cart, Orders/Detail và Admin Orders thành công, không lỗi JS chưa bắt |
| Đồng bộ runtime | SHA-256 của **7/7 file Commerce** đã cập nhật trong bản sao preview khớp source; không đổi cổng, DB hoặc restart server |
| Source | PHP lint/Node syntax và `git diff --check` đạt; HEAD vẫn là commit nền ở mục 1 |

Smoke đọc Cart có thể tự xin báo giá và cập nhật metadata báo giá; không chỉnh dòng giỏ, không tạo/xác nhận/hủy đơn, không thanh toán hoặc cấp tài nguyên trong DB preview. Các ca có thay đổi dữ liệu nghiệp vụ chỉ chạy trong DB test ngẫu nhiên khác. Không seed lại giỏ người dùng đang thao tác.

Ảnh đã xem trực tiếp: `cart-dark-390.png`, `orders-dark-1440.png`, ảnh VPS mobile và `live-preview-cart.png` trong `%TEMP%/vynx-commerce-browser`. Còn có ảnh sáng/tối VPS/Hosting/Cart/Orders/Detail/Admin cho đối chiếu. Kiểm responsive đợi transition đổi breakpoint kết thúc; không sửa ứng dụng bằng cách che overflow.

## 6. Dry-run migration, không áp dụng

Đã chạy trên **đúng database preview hiện hữu**, không có `--apply`:

```powershell
C:/xampp/php/php.exe scripts/commerce-schema.php --database=vynx_test_http_bc08ebbb4559a6be
```

Kết quả: `applied=false`, đủ 7 bảng hiện có, `missing=[]`, `problems=[]`. Không cần migration mới cho chọn một phần/Lưu-Xóa AJAX/giao diện Orders: dùng lại `quote_json`, revision và các bảng Phase 1 đã có.

Các suite database tạo schema trong DB test ngẫu nhiên của chính lần chạy để kiểm transaction/migration; không áp schema lên DB preview hiện hữu, staging trình bày hoặc production. Không sửa flag tại các môi trường đó. Không đọc file `.env` hoặc in credentials.

## 7. Source và file cần đối chiếu

Commit nền vẫn `a04612675e3e88f6b3ef0bf94e3c7644f0a0f9b5`, chưa có commit mới. Code Phase 1 và phản hồi mới đang nằm trong working tree, không phải đã được phát hành.

| Nhóm | File thay đổi trong lượt bổ sung |
|---|---|
| Backend | `backend/services/commerce.php`, `backend/services/commerce_catalog.php`, `backend/controllers/client/commerce.php` |
| Giao diện | `frontend/pages/account/commerce.php`, `frontend/pages/admin/commerce.php`, `frontend/public/assets/js/commerce.js`, `frontend/public/assets/css/commerce.css` |
| Kiểm thử | `tests/commerce.php`, `tests/commerce-browser.cjs`, `tests/fixtures/checkout/commerce-checks.php`, `tests/checkout-http.php`; mới: `tests/commerce-preview-smoke.cjs` |
| Tài liệu | Báo cáo bàn giao Phase 1, kế hoạch audit có ghi bổ sung mới nhất, và checklist này |

Danh sách đầy đủ các file của toàn bộ Phase 1, gồm các file đã thêm từ lượt trước, ở `VYNXCLOUD_COMMERCE_PHASE1_HANDOFF_2026-11-21.md`, mục 8. `.htaccess`, router, menu và phân quyền của lượt trước vẫn chưa commit; không bỏ sót khi người dùng duyệt phát hành sau này.

## 8. Điều kiện chốt

Chỉ ghi nghiệm thu đạt khi khách và admin đã đi hết bước tương ứng, đồng ý UI và xác nhận chức năng còn giới hạn đúng Phase 1. Các trường hợp chưa hài lòng ghi rõ URL, mã đơn fixture, thao tác, kết quả mong đợi và ảnh; không gửi secret.

Giữ preview đang chạy, không tự dừng hoặc tạo lại dữ liệu. Log/điểm dừng riêng nếu người dùng yêu cầu: `C:/Users/Meow/AppData/Local/Temp/vynx-commerce-preview-d0b3e4a0d7684a86`. Chưa thanh toán Order, chưa fulfillment, chưa Direct Payment, chưa thay luồng cũ sang Order-first, chưa nâng Waitlist thành preorder trả tiền.

**Chờ người dùng phê duyệt Giai đoạn 1. Không lập kế hoạch hoặc thực hiện Giai đoạn 2 trước phê duyệt đó.**
