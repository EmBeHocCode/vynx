<?php
/* VYNX-FEATURE: PRESENTATION_REPORT | Dashboard demo đọc số liệu đang có, không sửa quy tắc loại demo của báo cáo thật. */
require_once __DIR__ . '/presentation_dataset.php';
require_once __DIR__ . '/sales_report.php';

function vynx_presentation_service_health(array $services, int $now): array
{
    $counts = ['total'=>0, 'active'=>0, 'expiring'=>0, 'expired'=>0, 'attention'=>0, 'closed'=>0];
    foreach ($services as $service) {
        ++$counts['total'];
        $status = (string)$service['status'];
        $end = (int)$service['end_date'];
        if (in_array($status, ['terminated','deleted','cancelled'], true)) { ++$counts['closed']; continue; }
        if ($end > 0 && $end <= $now && in_array($status, ['active','expired','suspended','pending'], true)) { ++$counts['expired']; continue; }
        if ($status === 'active' && $end > $now) {
            ++$counts['active'];
            if ($end <= $now + 7 * 86400) ++$counts['expiring'];
        } else { ++$counts['attention']; }
    }
    return $counts;
}

function vynx_presentation_dashboard_report($db, array $actor, $month, ?int $now = null): array
{
    // Phải có quyền trước cả bước đọc marker database; query lỗi trả unavailable, không giả làm số 0.
    if (!vynx_admin_can($actor, 'finance.view')) return ['available'=>false, 'reason'=>'permission'];
    try { $period = vynx_sales_month($month); }
    catch (InvalidArgumentException $error) { return ['available'=>false, 'reason'=>'month']; }
    try {
        vynx_presentation_dataset_guard($db);
        $now ??= time();
        if ($now <= 0) throw new DomainException('Invalid report time');
        $orders = static function (array $row): array {
            $values = [];
            foreach (['orders','paid','unpaid','cancelled','amount'] as $key) $values[$key] = vynx_sales_integer($row[$key] ?? null);
            if ($values['orders'] !== $values['paid'] + $values['unpaid'] + $values['cancelled']) throw new RuntimeException('Order status counts do not match');
            return $values;
        };
        $aggregate = "COUNT(*) orders,COUNT(CASE WHEN status='paid' THEN 1 END) paid,COUNT(CASE WHEN status='unpaid' THEN 1 END) unpaid,COUNT(CASE WHEN status='cancelled' THEN 1 END) cancelled,COALESCE(SUM(CASE WHEN status='paid' THEN amount ELSE 0 END),0) amount";
        $totals = $orders($db->get_row_safe('SELECT '.$aggregate.' FROM tbl_invoices'));
        $selected = $orders($db->get_row_safe('SELECT '.$aggregate.' FROM tbl_invoices WHERE created_at>=? AND created_at<?', [$period['start'],$period['end']]));
        $customers = vynx_sales_integer($db->get_row_safe("SELECT COUNT(*) n FROM users WHERE COALESCE(level,'user') NOT IN ('admin','sp_admin','staff','ai_bot')")['n'] ?? null);
        $tickets = vynx_sales_integer($db->get_row_safe("SELECT COUNT(*) n FROM tbl_tickets WHERE status='open'")['n'] ?? null);
        $health = [];
        foreach (['vps'=>'tbl_cloudvps','hosting'=>'purchased_hosting'] as $kind=>$table) {
            // Tên bảng nằm trong whitelist nội bộ; không lấy từ GET. Không đọc password hoặc gọi API nhà cung cấp.
            $rows = $db->get_list_safe("SELECT status,end_date FROM `$table` WHERE provider='demo'".($kind === 'hosting' ? ' AND trash=0' : ''), []);
            $health[$kind] = vynx_presentation_service_health($rows, $now);
        }
        $daily = [];
        for ($day=1; $day<=$period['days']; ++$day) $daily[sprintf('%s-%02d', $period['month'], $day)] = ['count'=>0,'amount'=>0];
        $dailyRows = $db->get_list_safe("SELECT DATE(created_at) day,COUNT(*) count,SUM(amount) amount FROM tbl_invoices WHERE status='paid' AND created_at>=? AND created_at<? GROUP BY day ORDER BY day", [$period['start'],$period['end']]);
        foreach ($dailyRows as $row) {
            if (!isset($daily[$row['day']])) throw new RuntimeException('Daily result outside selected month');
            $daily[$row['day']] = ['count'=>vynx_sales_integer($row['count']), 'amount'=>vynx_sales_integer($row['amount'])];
        }
        if (array_sum(array_column($daily,'count')) !== $selected['paid'] || array_sum(array_column($daily,'amount')) !== $selected['amount']) throw new RuntimeException('Daily totals do not match month');
        $months = $db->get_list_safe("SELECT DATE_FORMAT(created_at,'%Y-%m') month,$aggregate FROM tbl_invoices GROUP BY month ORDER BY month DESC LIMIT 6", []);
        foreach ($months as &$row) { $row = ['month'=>$row['month']] + $orders($row); } unset($row);
        $recent = $db->get_list_safe('SELECT i.id,i.user_id,i.description,i.status,i.amount,i.created_at,u.username,u.name FROM tbl_invoices i JOIN users u ON u.id=i.user_id ORDER BY i.created_at DESC,i.id DESC LIMIT 10', []);
        $today=(new DateTimeImmutable('@'.$now))->setTimezone(new DateTimeZone('Asia/Ho_Chi_Minh'))->setTime(0,0);
        $deposits=[];
        foreach(['all'=>null,'month'=>[$period['start'],$period['end']],'today'=>[$today->format('Y-m-d H:i:s'),$today->modify('+1 day')->format('Y-m-d H:i:s')]] as $key=>$range){
            $where=$range?' WHERE create_time>=? AND create_time<?':'';$params=$range?array_map('strtotime',$range):[];
            $row=$db->get_row_safe('SELECT COUNT(*) count,CAST(COALESCE(SUM(amount),0) AS DECIMAL(18,0)) amount FROM invoices'.$where,$params);
            $deposits[$key]=['count'=>vynx_sales_integer($row['count'] ?? null),'amount'=>vynx_sales_integer($row['amount'] ?? null)];
        }
        $deposits['wallet_total']=vynx_sales_integer($db->get_row_safe("SELECT COALESCE(SUM(money),0) amount FROM users WHERE COALESCE(level,'user') NOT IN ('admin','sp_admin','staff','ai_bot')")['amount'] ?? null);
        $deposits['recent']=$db->get_list_safe('SELECT i.id,i.user_id,i.trans_id,i.payment_method,i.description,i.amount,i.create_time,u.name,u.username FROM invoices i JOIN users u ON u.id=i.user_id ORDER BY i.create_time DESC,i.id DESC LIMIT 10',[]);
        return ['available'=>true,'period'=>$period,'totals'=>$totals,'selected'=>$selected,'customers'=>$customers,'tickets'=>$tickets,'health'=>$health,'daily'=>$daily,'months'=>$months,'recent'=>$recent,'deposits'=>$deposits,'at'=>$now];
    } catch (DomainException $error) {
        return ['available'=>false,'reason'=>'environment'];
    } catch (Throwable $error) {
        return ['available'=>false,'reason'=>'query'];
    }
}
