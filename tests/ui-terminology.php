<?php
$root=dirname(__DIR__);$checks=[];
$expectations=[
 'frontend/components/presentation-dashboard.php'=>['Tiền vào và số dư ví','Tổng tiền vào','Tiền vào hôm nay','toàn bộ người dùng','Đơn đã thanh toán','Giao dịch tiền vào gần đây'],
 'frontend/layouts/admin/header.php'=>['Tiền vào hôm nay:','Tài khoản:','Đơn hàng Hosting'],
 'frontend/pages/admin/recharge/bank.php'=>['Tiền vào qua ngân hàng','tách riêng với doanh số dịch vụ','Tiền vào qua ngân hàng (VND)'],
 'frontend/pages/account/payments.php'=>['Ví của bạn','Chuyển tiền vào ví','Tổng tiền được ghi nhận','Lịch sử chuyển tiền'],
 'frontend/pages/account/balance.php'=>['Số dư trước','Số dư sau'],
 'frontend/pages/admin/history/transactions.php'=>['Số dư trước','Số dư sau','Tên đăng nhập','Số dòng:','Khoảng thời gian:'],
 'frontend/pages/account/invoice.php'=>['Hóa đơn dịch vụ','TỔNG ĐÃ THANH TOÁN','Chờ thanh toán'],
 'frontend/pages/billing/index.php'=>['Chuyển tiền vào ví','Số tiền chuyển vào ví (VNĐ)','Đã ghi nhận chuyển khoản','Tạo mã QR chuyển khoản'],
 'frontend/public/assets/js/deposit-status.js'=>['Đã ghi nhận chuyển khoản','Đang chờ ghi nhận chuyển khoản…'],
];
foreach($expectations as $file=>$labels){$source=file_get_contents($root.'/'.$file);foreach($labels as $label)$checks[$file.' contains '.$label]=str_contains($source,$label);}
foreach(['frontend/layouts/admin/header.php','frontend/layouts/admin/footer.php','frontend/layouts/app/header.php','frontend/layouts/app/footer.php'] as $file){$source=file_get_contents($root.'/'.$file);$checks['stable local asset versions: '.$file]=!preg_match('~(?:src|href)="/assets/[^"\n]+\?v=<\?= time\(\)~',$source);}
foreach(['frontend/layouts/admin/header.php','frontend/layouts/app/header.php'] as $file)$checks['shared navigation loaded: '.$file]=str_contains(file_get_contents($root.'/'.$file),'/frontend/components/list-navigation.php');
$source=file_get_contents($root.'/frontend/components/presentation-dashboard.php');
$checks['dashboard does not expose raw paid labels']=!str_contains($source,'>Paid<')&&!str_contains($source,'Đơn paid')&&!str_contains($source,'Chỉ đơn paid');
$checks['bank deposits are not described as sales revenue']=!str_contains(file_get_contents($root.'/frontend/pages/admin/recharge/bank.php'),'doanh thu');
$checks['historical balance is not labeled current balance']=!str_contains(file_get_contents($root.'/frontend/pages/account/balance.php'),'<th>Số dư hiện tại</th>');
foreach($checks as $name=>$pass)echo($pass?'PASS: ':'FAIL: ').$name.PHP_EOL;
exit(in_array(false,$checks,true)?1:0);
