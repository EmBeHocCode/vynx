# Ambient background và floating surfaces — 24/10/2026

## Phạm vi

Chỉ landing V2: thêm partial trang trí, CSS và JS riêng; nạp có điều kiện trong header/footer. Không thay nội dung sản phẩm, session/account/menu, CAPTCHA, endpoint, database, provider hoặc Meow-AI. Không thêm thư viện. Không commit/push/deploy lần rework này.

Source chính: `C:/xampp/htdocs/vynx_v1.1.0`. Cùng các thay đổi presentation được chuẩn bị trong worktree release dựa trên main mới để không mất các contract production đã ghép; không đồng bộ đè các file nghiệp vụ giữa hai checkout. Giữ nguyên `sql-export/`.

## Thiết kế

- Một scene fixed toàn màn hình: graphite/black, dải ánh sáng đỏ rượu vang phủ rộng, haze trôi 38 giây, lưới 96px và texture mảnh. Không dùng orb/bokeh, neon, pastel, canvas/WebGL hoặc smooth-scroll hijacking.
- 18 điểm nhỏ trôi chậm 28–56 giây; điện thoại chỉ hiện 8 điểm. Toàn bộ scene `aria-hidden`, không bắt chuột, không tham gia layout.
- Console, service/pricing/bento và sơ đồ là các surface trong suốt tối, viền highlight mỏng và bóng rộng. Chỉ Console/sơ đồ có blur 5px; tắt blur trên mobile. Section nội dung giữ layout không khung; CTA cuối được bỏ lớp card bao section.
- Giữ entrance/reveal hiện có. Ambient light đáp ứng chuột, parallax tối đa 5px và hover lift 3–6px. JS chỉ schedule khi có input/cuộn và tự dừng khi đã tới vị trí đích; chỉ đọc geometry surface ở gần viewport.
- Hidden/pagehide dừng motion; pageshow khôi phục. Reduced motion tắt animation/lift/parallax, reduced transparency dùng surface đặc. Touch không chạy pointer/parallax nhưng vẫn có ambient CSS nhẹ.
- Sửa xung đột grid mobile đã tồn tại: base CSS còn `grid-auto-flow: column` dù V2 đặt một cột. V2 giờ reset auto-flow/auto-columns/margin/overflow để ba gói xếp dọc, không bị cắt card ngoài khung.

## Bằng chứng

| Loại | Kết quả |
|---|---|
| Syntax | PHP lint header/footer/partial; Node syntax JS mới và landing-v2: PASS |
| Unit | `node tests/landing-atmosphere.cjs`: 6 nhóm PASS, gồm absent scene, visible-only parallax, frame settling, reduced motion, visibility/lifecycle và touch budget |
| Regression contract | Worktree release: `php tests/landing-v2.php` 28/28 PASS, không DB/provider |
| Browser thật local | Apache/PHP tại http://127.0.0.1:8086/: nền fixed, scene top=0 khi cuộn, motion particle/haze thay đổi theo thời gian, ánh sáng theo chuột; pricing hover có lift -6px + drift giới hạn |
| Responsive | Đo trực tiếp các viewport CSS 1440, 768, 389, 358px: không document overflow và không card vượt ngang. Mobile còn 8 hạt và blur none |
| Accessibility/fallback | Browser emulation reduced motion: particle animation none, translate none, H1 vẫn hiện. Tắt JavaScript rồi reload: H1 và 3 gói vẫn hiện |
| UI | Menu mobile, theme sáng/tối, tab ứng dụng và FAQ hoạt động; href đăng nhập vẫn /login; không log JS error quan sát được |
| Giới hạn | Không login/logout thật vì CAPTCHA local; không gửi chat, tạo đơn, thanh toán, OAuth hoặc provisioning |

App đang zoom 67%, nên kích thước cửa sổ không bằng CSS viewport. QA bù zoom rồi đọc `innerWidth` thực; 358px là viewport nhỏ nhất công cụ này đạt trong phiên. Không tuyên bố đã kiểm tra browser 320px.

Artifact thật ngoài repo: `C:/Users/Meow/.codex/visualizations/2026/10/24/vynx-local-integration/`: `ambient-qa.json`, `ambient-desktop.jpg`, `ambient-pricing-1440.jpg`, `ambient-mobile-358.jpg`, `ambient-light-mobile.jpg`, `ambient-no-js.jpg`. Screenshot chụp qua API CDP được hỗ trợ sau khi API screenshot thông thường báo không chụp được.

## Chạy local

### Bổ sung theo phản hồi phần 05

- Chưa commit/push/deploy: chủ dự án yêu cầu tạm dừng để sửa phần ba bước.
- Section process không còn nền đặc. Ba thẻ dùng chung surface/border/shadow/hover với các thẻ khác, có icon Remix Icon, số 01–03 và mũi tên nối ngang; dưới 640px xếp dọc, mũi tên hướng xuống. Không đổi markup, nội dung hay URL.
- Sửa CSS mobile kế thừa: bỏ grid ba cột trong từng thẻ (làm h3 co về 0px) và line-clamp mô tả. Browser sau sửa: tiêu đề có chiều rộng bình thường, không cắt mô tả.
- Kiểm tra bổ sung trên viewport CSS thực tế 1538/854/398px, không tràn ngang trang; light theme dùng surface trắng trong, section vẫn transparent; reduced motion có translate none và transition 0s. Đây là lượt kiểm tra bổ sung, không thay các số đo viewport trước đó.
- Ảnh desktop thật: `process-cards-desktop.jpg` trong thư mục artifact nêu trên. Không kiểm thử giao dịch hoặc đăng nhập mới.

Preview hiện nghe trên loopback 8086. Cấu hình Apache riêng ngoài repo; không đổi XAMPP toàn cục. Khi cần khởi động lại:

```powershell
& 'C:/xampp/apache/bin/httpd.exe' -f 'C:/Users/Meow/.codex/visualizations/2026/10/24/vynx-local-integration/httpd-local.conf'
```

Nếu 8086 đang chạy thì dùng preview hiện hành, không chạy thêm tiến trình. Production chưa có rework nền này.
