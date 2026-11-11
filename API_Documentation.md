# Tài liệu Agency API — Tdhost - Cung cấp cloud vps, hosting rẻ nhất Việt Nam

> **Tham khảo lịch sử, chưa xác minh lại contract nhà cung cấp trong đợt dọn tài liệu 29/10/2026.** Controller/adapter hiện tại là nguồn đối chiếu tích hợp Vynx. Không xem rate limit, endpoint hoặc ví dụ bên dưới là cấu hình production/SLA đã được phê duyệt. Tổng quan: [docs/KIEN_TRUC_VA_NGHIEP_VU.md](docs/KIEN_TRUC_VA_NGHIEP_VU.md).

> API đại lý: quản lý VPS, Hosting, Tên miền, Cronjob tự động.

## 1. Xác thực & Cơ bản

- **Base URL**: `https://tdhost.net/api/agency`
- **Xác thực**: header `Authorization: Bearer {token}` — hoặc tham số `token` qua GET/POST.
- **API Token của bạn**: `YOUR_API_TOKEN`
- **Response**: `{ "error": 0, "message": "...", "data": ... }` (error 0 = thành công, 1 = thất bại).
- **Rate limit**: 120 request / 60 giây theo token (vượt → HTTP 429).

### Lấy token — `POST /get-token`

| Tham số | Bắt buộc | Mô tả |
|---|---|---|
| username | Có | Tên đăng nhập |
| password | Có | Mật khẩu |

```bash
curl -X POST "https://tdhost.net/api/agency/get-token" -d "username=myuser&password=mypass"
```

### Thông tin tài khoản — `GET /get-info`

```bash
curl -X GET "https://tdhost.net/api/agency/get-info" -H "Authorization: Bearer YOUR_API_TOKEN"
```

```json
{ "error": 0, "message": "Thành công", "data": { "id": 1, "username": "myuser", "email": "myuser@gmail.com", "money": 500000, "total_money": 1200000, "chietkhau": 5, "create_date": "2026-01-01 00:00:00" } }
```

---

# CLOUD VPS

## Danh sách gói — `GET /get-product?site=VNCLOUD`
`site`: `VNCLOUD` (mặc định) hoặc `CLOUDNEST`. Trả về `id, name, cpu, ram, disk, bandwidth, pricing`.

## Danh sách OS — `GET /get-list-os?site=VNCLOUD`
Trả về `data.os-vps[]` gồm `os-id`, `os-name`.

## Chu kỳ thanh toán — `GET /get-list-billing-cycle`
Trả về `[{key,label}]`: monthly / quarterly / semi_annually / annually.

## Mua VPS — `POST /order/create-order`

| Tham số | Bắt buộc | Mô tả |
|---|---|---|
| product_id | Có | ID gói VPS |
| os | Có | OS ID |
| billing_cycle | Có | `monthly`, `quarterly`, ... |
| addon_cpu / addon_ram / addon_disk | Không | Nâng cấp thêm (disk: đơn vị 10GB) |

```bash
curl -X POST "https://tdhost.net/api/agency/order/create-order" \
  -H "Authorization: Bearer YOUR_API_TOKEN" \
  -d "product_id=1&os=7&billing_cycle=monthly"
```
```json
{ "error": 0, "message": "Tạo VPS thành công", "data": { "vps_id": 326, "price": 70000 } }
```

## Danh sách VPS đã mua — `GET /get-list-vps`
## Chi tiết VPS — `GET /get-info-vps?vps_id=326`
## Điều khiển — `POST /action-vps` với `vps_id` + `action`:
- `on` / `off` / `restart` — bật / tắt / khởi động lại
- `confirm-rebuild-vps` (+ `os_id`) — cài lại OS (xóa sạch dữ liệu!)
- `renew-vps` — gia hạn 1 chu kỳ
## Lịch sử — `GET /history-action-vps`

```bash
curl -X POST "https://tdhost.net/api/agency/action-vps" \
  -H "Authorization: Bearer YOUR_API_TOKEN" \
  -d "vps_id=326&action=restart"
```

---

# HOSTING

## Danh sách gói — `GET /get-hosting-packages`
Trả về `id, name, price, disk_quota, bandwidth_limit, package_name`.

## Mua Hosting — `POST /order/create-order-hosting`

| Tham số | Bắt buộc | Mô tả |
|---|---|---|
| package_id | Có | ID gói hosting |
| domain | Có | Tên miền chính |
| months | Không | Số tháng (mặc định 1) |

```bash
curl -X POST "https://tdhost.net/api/agency/order/create-order-hosting" \
  -H "Authorization: Bearer YOUR_API_TOKEN" \
  -d "package_id=1&domain=example.com&months=1"
```
```json
{ "error": 0, "message": "Tạo hosting thành công", "data": { "username": "example", "password": "...", "ip": "1.2.3.4", "domain": "example.com" } }
```

## Danh sách Hosting — `GET /get-list-hosting`

---

# TÊN MIỀN

## Bảng giá TLD — `GET /get-domain-tlds`
Trả về `id, tld, register_price, renew_price`.

## Đăng ký tên miền — `POST /order/create-order-domain`

| Tham số | Bắt buộc | Mô tả |
|---|---|---|
| domain | Có | VD: `example.com` |
| ns1 | Có | Nameserver 1 |
| ns2 | Có | Nameserver 2 |

```bash
curl -X POST "https://tdhost.net/api/agency/order/create-order-domain" \
  -H "Authorization: Bearer YOUR_API_TOKEN" \
  -d "domain=example.com&ns1=ns1.host.com&ns2=ns2.host.com"
```
```json
{ "error": 0, "message": "Đã tạo đơn tên miền, chờ admin duyệt", "data": { "trans_id": "...", "domain": "example.com", "price": 250000, "status": "Pending" } }
```

## Danh sách tên miền — `GET /get-list-domain`

---

# CRONJOB

## Danh sách máy chủ — `GET /cronjob/servers`
Trả về `id, name, price, limit_minute, quantity`.

## Tạo Cronjob — `POST /cronjob/create`

| Tham số | Bắt buộc | Mô tả |
|---|---|---|
| url | Có | URL cần gọi |
| cron_expression | Có | Biểu thức cron (vd `*/5 * * * *`) |
| server_id | Có | ID máy chủ cronjob |
| months | Không | Số tháng thuê (mặc định 1) |
| method | Không | `GET` (mặc định), `POST`, ... |
| headers | Không | Headers (dạng chuỗi) |
| body | Không | Body request |

```bash
curl -X POST "https://tdhost.net/api/agency/cronjob/create" \
  -H "Authorization: Bearer YOUR_API_TOKEN" \
  -d "url=https://example.com/cron&cron_expression=*/5 * * * *&server_id=1&months=1&method=GET"
```

## Danh sách Cronjob — `GET /cronjob/list?limit=50`
## Log chạy — `GET /cronjob/logs?trans_id=XXX`
## Tạm dừng / Kích hoạt / Gia hạn / Xóa — `POST /cronjob/{stop|active|renew|delete}` với `trans_id`

---

## Mã lỗi

| Mã / HTTP | Mô tả |
|---|---|
| error: 0 | Thành công |
| error: 1 | Thất bại — xem `message` |
| 401 | Token không hợp lệ hoặc tài khoản bị khóa |
| 400 | Thiếu tham số hoặc tham số không hợp lệ |
| 404 | Endpoint không tồn tại |
| 429 | Vượt giới hạn request (120/60s) |

```json
{ "error": 1, "message": "Số dư không đủ. Cần 70.000đ", "data": null }
```

---

*Tài liệu tạo tự động từ Tdhost - Cung cấp cloud vps, hosting rẻ nhất Việt Nam — https://tdhost.net/api/agency*
