# RBAC handoff

## Mục tiêu đã triển khai

- Thêm helper quyền tập trung tại `backend/services/admin_permissions.php`.
- Hỗ trợ role `admin`, `sp_admin`, `staff`, `ai_bot`, `member`.
- `admin` giữ quyền cao nhất và vẫn tương thích dữ liệu cũ `level = admin`.
- `sp_admin` được thao tác nghiệp vụ, xem tài chính và tạo đề nghị tài chính, nhưng không được ghi hệ thống/cài đặt/giao diện và không được sửa tài khoản Admin tối cao hoặc bot.
- `staff` được vào dashboard nghiệp vụ, ticket, dịch vụ, bài viết, coupon, xem tài chính và tạo đề nghị tài chính; không được cộng/trừ số dư trực tiếp, không được đối soát/duyệt tiền.
- `ai_bot` không được vào admin UI/API chung và `vynx_admin_can($bot, 'ai.chat')` trả về false.

## Helper chính

- `vynx_admin_role(array $user): string`
- `vynx_admin_role_label(array $user): string`
- `vynx_admin_can(array $user, string $permission): bool`
- `vynx_admin_require(array $user, string $permission, bool $json = false): void`
- `vynx_admin_can_manage_user(array $actor, array $target, array $changes = []): bool`

`vynx_admin_can()` mặc định chặn user thiếu `id`, user bị khóa, `member` và `ai_bot`.

## Permission đang dùng

- `admin.access`: vào backoffice.
- `ai.chat`: chat/copilot admin, chỉ `admin`, `sp_admin`, `staff`.
- `system.write`: chỉ `admin`.
- `system.view`: `admin`, `sp_admin`.
- `users.view`: `admin`, `sp_admin`, `staff`.
- `users.write`, `users.delete`: `admin`, `sp_admin`, có target protection.
- `finance.view`: `admin`, `sp_admin`, `staff`.
- `finance.proposal`: `admin`, `sp_admin`, `staff`.
- `finance.write`: chỉ `admin`.
- `services.write`, `ticket.write`, `content.write`, `coupon.write`: `admin`, `sp_admin`, `staff`.

## Các điểm đã gắn guard

- Admin layout: `frontend/layouts/admin/header.php`, `frontend/layouts/admin/footer.php`, `frontend/layouts/admin/sidebar.php`.
- Quản lý user: `frontend/pages/admin/users/index.php`, `frontend/pages/admin/users/edit.php`, `backend/services/admin_user_security.php`.
- Backend action chung: `backend/controllers/admin/delete.php`, `backend/controllers/admin/update.php`, `backend/controllers/admin/ticket.php`, `backend/controllers/admin/hosting.php`, `backend/controllers/admin/actionvps.php`, `backend/controllers/admin/addhost.php`, `backend/controllers/admin/addhandmadehost.php`, `backend/controllers/admin/del_cronjob.php`, `backend/controllers/admin/vps_reconcile.php`.
- System read-only cho quản trị nghiệp vụ: `frontend/pages/admin/system/settings.php`, `frontend/pages/admin/system/theme.php`.
- Meow finance proposal: `backend/services/ai_finance.php`, `backend/controllers/admin/meow_finance.php`, `frontend/pages/admin/meow-finance.php`, `frontend/public/assets/js/meow-ai-finance.js`.
- Ca trực hỗ trợ: `backend/services/support_ai.php` kiểm tra quyền `ticket.write` ngay trong service, và `backend/services/ai_finance.php` dùng cùng helper ca trực để không tự duyệt ngoài ca khi Admin tối cao/quản trị nghiệp vụ/staff đang trực.
- Hosting/WHM/ticket/notification: `frontend/pages/admin/hosting/package.php` dùng `services.write`; `frontend/pages/admin/hosting/whm-list.php` và `frontend/pages/admin/hosting/whm-edit.php` dùng `system.view/system.write` và mask mật khẩu WHM khi chỉ xem; `frontend/pages/admin/ticket/view.php` dùng `ticket.write`; `backend/controllers/client/notifications.php` dùng `admin.access` thay hard-code `level=admin`.

## Giới hạn cần nhớ

- Chưa triển khai workflow duyệt đề nghị tiền riêng ngoài bảng Meow finance hiện có.
- Staff/quản trị nghiệp vụ chỉ tạo đề nghị tài chính bằng bằng chứng đã ký; duyệt/thực thi tiền vẫn chỉ Admin tối cao hoặc worker AI theo policy cũ.
- Một số trang cấu hình dịch vụ có thể vẫn hiển thị dữ liệu nhạy cảm của nhà cung cấp nếu user có `services.write`; nếu cần che secret theo role thì nên làm thêm một pass riêng.
- Các trang WHM đã chặn/mask secret cho role không có `system.write`; các cấu hình nhà cung cấp khác nếu thêm về sau nên đi theo cùng mẫu: `system.view` để xem đã mask, `system.write` mới được ghi secret.
