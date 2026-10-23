# Interactive lighting — nghiệm thu local 24/10/2026

## Phạm vi và quyết định

- Nguồn chính: `C:/xampp/htdocs/vynx_v1.1.0`; chuẩn bị cùng thay đổi presentation tại worktree `codex/landing-release`, không chép đè file nghiệp vụ giữa hai checkout.
- Chưa commit, push hoặc deploy theo yêu cầu tạm dừng của chủ dự án. Không sửa LittleCloud, DB/config, tài khoản, CAPTCHA, bot, thanh toán hoặc nhà cung cấp. Giữ nguyên `sql-export/`.
- Tham chiếu hướng trải nghiệm: [Lenis](https://lenis.dev/), [Showcase](https://lenis.dev/showcase). Không sao chép trang hoặc thêm Lenis/smooth-scroll hijacking; giữ cuộn native.
- Prompt đính kèm kết thúc dở ở dòng “Không dùng CSS” trong mục 3. Không suy diễn phần bị thiếu; thực hiện các yêu cầu đã rõ, đặc biệt không dùng chung pointer/transform state.

## Kiến trúc

| Hệ | File | Quyền sở hữu |
|---|---|---|
| Hero | `spotlight.php`, `landing-spotlight.css`, `landing-spotlight.js` | Lắng nghe chuột ở Hero; chỉ ghi biến `--hero-*` trên scene riêng |
| Global | `atmosphere.php`, `landing-atmosphere.css`, `landing-atmosphere.js` | Ambient CSS, hạt, parallax cuộn; chỉ ghi `--space-depth` và độ lệch surface ngoài Hero; không đọc pointer |
| Tích hợp | landing header/footer, `sections-v2.php` | Nạp có điều kiện V2, thay hai div ánh sáng cũ bằng partial riêng |
| Fallback cũ | `landing-v2.js` | Không chạy handler ánh sáng cũ khi có một trong hai scene mới |

- Hero: base tĩnh, primary, secondary trễ, haze và bốn mép sáng; phủ overscan 32%, gradient lớn hòa thành vùng sáng chứ không tạo vật thể/quả cầu. Chỉ transform các lớp đã vẽ.
- Pointer target tách rendered position; exponential damping theo thời gian, ba thời gian phản ứng 240/620/1050 ms. Không spring hoặc clamp vị trí vào mép. Rời chuột chỉ giảm energy trong 480 ms; vị trí không giật về giữa.
- RAF tự dừng sau khi hội tụ; dừng khi hidden/pagehide/offscreen, reduced motion hoặc coarse pointer. Không reset DOM/engine khi đổi theme; dark/light là hai lớp paint crossfade 650 ms.
- Global: nền graphite, dải red-wine, haze, lưới/texture và 18 hạt 1–2px. Drift 47–113 giây và shimmer 19–47 giây, negative delay và quỹ đạo khác nhau. Desktop light còn 10 hạt; mobile dark 8/light 5. Hạt nằm sau nội dung.
- Light: nền neutral sáng, chiếu sáng pha loãng và ambient shadow thay vì dùng lại glow tối. Surface có bóng riêng cho light; phần 05 vẫn là ba thẻ nổi nối ngang/dọc.
- Theo bổ sung của chủ dự án: header light, menu mobile, login/account button, icon, active/hover nav, utility, CTA, outline button và nút/sơ đồ use-case có bảng màu sáng riêng.
- Sửa lỗi fallback xác nhận bằng browser: JavaScript tắt làm root thiếu theme nên chữ card đen trên panel tối. HTML V2 giờ có dark mặc định; script lựa chọn theme lưu trước đó vẫn ghi đè như cũ. Không tác động theme mặc định các trang non-V2.

## Kiểm tra thực tế

| Loại | Bằng chứng và kết quả |
|---|---|
| PHP syntax | Header/footer/atmosphere/spotlight/sections: PASS |
| JS syntax | Hai engine mới: Node syntax PASS |
| Unit mô phỏng | `node tests/landing-atmosphere.cjs`: 8 nhóm PASS |
| Physics | Monotonic/no overshoot, leave không recenter, so sánh 60/120 Hz và tự hết RAF: PASS trong unit, không phải số đo FPS thiết bị |
| Engine isolation | Unit kiểm tra pointer không đổi global state; browser thấy primary/secondary khác offset, global depth giữ 0 khi chuột ở Hero |
| Lifecycle | Unit kiểm tra reduced motion, hidden, pagehide/pageshow và Hero offscreen; browser reduced motion: particle/ribbon animation none, pseudo transition 0s |
| Regression template | Worktree release: `php tests/landing-v2.php`: 28/28 PASS, không DB/provider |
| Browser responsive | Local Apache/PHP; các viewport CSS đo thực tế 1538 desktop, 854 tablet, 358 mobile: không tràn ngang trang, ba bước không bị cắt chữ |
| Light controls | Năm mẫu tính từ computed colors và alpha-composited header: active nav 6.80:1, login 10.25:1, CTA 5.46:1, menu icon 9.20:1, utility 6.00:1. Đây không phải audit WCAG toàn trang |
| Fallback không JS | Sau sửa: theme dark từ HTML, H1 hiện, chữ h3 card rgb(245,245,245), đủ ba bước |
| Tích hợp UI | Theme/menu thật đã thao tác; login href /login, không thay header account/session contract |

## Ảnh và giới hạn

Artifact ngoài repo: `C:/Users/Meow/.codex/visualizations/2026/10/24/vynx-local-integration/`.

- `advanced-hero-dark-static.jpg`, `advanced-hero-dark.jpg`: Hero tĩnh/tương tác dark.
- `advanced-hero-light.jpg`: Hero light và header mới; `advanced-surfaces-light.jpg`: thẻ light.
- `advanced-mobile-light-menu.jpg`: menu mobile light thật.
- `advanced-lighting-qa.json`: số đo browser và đối chiếu kiểm tra.

Screenshot chỉ được liệt kê khi đã chụp thật; số đo viewport lấy innerWidth, không lấy kích thước override của app. Không tuyên bố FPS/CWV, tương thích mọi thiết bị hoặc không flash dưới mọi điều kiện. Không login/logout E2E vì CAPTCHA local; không gửi chat, OAuth, tạo đơn, thanh toán hoặc provisioning. Test template không thay thế các kiểm tra đó.

## Xem local

Mở [preview](http://127.0.0.1:8086/), Ctrl+F5, thử rê chuột ở Hero và đổi theme trên header. Mobile mở menu để đổi theme. Preview dùng Apache riêng trên loopback; không đổi cấu hình XAMPP hay production.
