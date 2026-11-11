# Hosting mo phong cho do an

Trang thai: da trien khai trong source, chua commit/deploy va chua ap migration vao database ung dung. Kiem thu dung database tam rieng.

## Pham vi

- Che do `hosting_provider_mode=demo` khong goi WHM/cPanel; lop transport cung chan ket noi. Cac dich vu cu giu `provider=live`, khong tu chuyen thanh demo va khong duoc thao tac NCC khi che do do an dang bat.
- Don moi ghi `provider=demo`, cap IP tai lieu `192.0.2.20` va thong tin dang nhap mau. Khong tao website, tai khoan cPanel, SSL, backup hay tai nguyen luu tru that.
- Moi tai khoan co vi Hosting demo rieng, khoi tao 1.000.000 don vi mo phong khi giao dich dau tien. Khong doc/tru `users.money` de thanh toan, khong ghi `log_balance`, hoa don that, coupon that hoac gui email/Telegram.
- Gia va goi lay tu catalog database; neu catalog rong, migration them ba goi mau. Khong sua gia/goi da co. Ma giam gia va chiet khau tai khoan khong ap dung vao vi demo.
- Mua, gia han, nang cap, doi mat khau, cai lai, doi mien, chuyen chu so huu, xoa, addon/subdomain/Cron/IP va quan tri khoa/mo khoa deu la trang thai database. Cron chi luu cau hinh, khong chay URL. Chi so su dung mau bat dau bang 0, khong gia lam so lieu nha cung cap.

## Luong va du lieu

```mermaid
flowchart LR
    A[Chon goi va chu ky] --> B[Xac nhan mo phong + CSRF]
    B --> C[Khoa tai khoan va vi demo]
    C --> D{Ma giao dich da co?}
    D -- Co --> E[Tra lai bien nhan da luu]
    D -- Chua --> F[Kiem tra goi, domain, so du demo]
    F --> G[Tru vi demo + tao dich vu + luu bien nhan]
    G --> H[Commit cung mot transaction]
    H --> I[Lich su / bang dieu khien demo]
```

`hosting_demo_orders` luu bien nhan mua va payload hash ben vung. `hosting_operations` ghi cac lenh quan ly bang action `demo_*`. `hosting_demo_wallets` tach biet tien mo phong; `hosting_demo_services` giu domain duy nhat va cau hinh. Loi database rollback ca vi, dich vu va bien nhan; thao tac trung ma khong tru/tang han hai lan. Intent tren browser giu qua reload/loi mang va co endpoint tra cuu chi doc.

## Cai dat va bao toan

1. Backup source va database, doi chieu cac file can phat hanh; khong gom thay doi bot/dashboard khong lien quan.
2. Can migration `20261031_service_management.sql` truoc, sau do `backend/migrations/20261101_hosting_demo.sql`. Bang `users`, `purchased_hosting` va cac bang giao dich/demo phai la InnoDB. Khong tu chuyen engine hay xoa du lieu.
3. Migration moi them cot `purchased_hosting.provider` mac dinh `live`, ba bang demo va option mode neu chua ton tai. No khong sua so du, domain, ngay het han hay credential cu. Neu option da la `live`, phai bat `demo` co chu dich truoc khi dung cho do an.
4. Phat hanh dong bo helper, controller mua/quan ly, transport guard, ba cron Hosting va giao dien. Giu `service-intents.js` hien huu. Cron demo chi danh dau het han, khong tu dong thu tien/xoa dich vu.
5. Tong doanh thu tren trang quan tri Hosting loai `provider=demo`; bien nhan demo khong duoc dua vao hoa don/doanh thu thuc. Doi mode khong doi nguon goc dich vu demo da tao.

## Kiem thu

```powershell
C:/xampp/php/php.exe -d disable_functions=curl_init,curl_exec,mail tests/hosting-demo.php
C:/xampp/php/php.exe tests/checkout-http.php --demo --hosting-demo
C:/xampp/php/php.exe tests/service-management.php
```

Browser fixture: `tests/checkout-http.php --demo --hosting-demo --preview-only`, sau do chay `tests/hosting-demo-browser.cjs --url=http://127.0.0.1:<port> --channel=msedge --module=<playwright> --out=<thu-muc-evidence>`. Fixture dung tai khoan/dich vu gia, co guard database va xoa rieng du lieu tam khi dung. Khong kiem thu mua hang that tren production.

Ket qua 01/11/2026: bo nghiep vu demo dat voi cURL/mail bi vo hieu hoa (ke ca rollback bien nhan va khoa vi dong thoi); HTTP 12/12; browser 8/8, khong loi JavaScript hay request NCC, desktop/tablet/mobile va Dark/Light. Regression quan ly dich vu 44 ca, TLS 10 ca va cron VPS 10 ca dat. Evidence browser: `C:/Users/Meow/.codex/visualizations/2026/11/01/hosting-demo-browser-verified/`. Da kiem tra truc tiep anh light mobile va dark desktop. Khong dung ket qua nay de khang dinh ban deploy da thay doi.

## Gioi han trinh bay

Day la mo phong nghiep vu e-commerce, khong phai dich vu Hosting van hanh that. Bang dieu khien demo khong phai cPanel day du, khong co upload file hay chay web/Cron. Chua co UI nap/reset vi demo; khi het vi, thao tac bi tu choi va khong chuyen sang tru vi that. Can ghi ro gioi han nay trong bao cao va slide.
