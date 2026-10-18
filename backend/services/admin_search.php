<?php
require_once __DIR__ . '/search_filters.php';
require_once __DIR__ . '/admin_permissions.php';

function admin_search_load($db, array $actor, array $input): array
{
    if (!vynx_admin_can($actor, 'dashboard.view')) throw new DomainException('Không có quyền tìm kiếm quản trị.');
    $query = vynx_search_input($input, 'q');
    if ($query === '') return ['query'=>$query, 'sections'=>[], 'total'=>0];
    $tables = array_column($db->get_list_safe('SELECT TABLE_NAME AS name FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()'), 'name');
    // Projections intentionally omit credentials, identity documents and bot memory.
    $sources = [
        ['Thành viên','users.view',['users'],'users u','u.id, u.username AS title, u.email AS detail',
            ['CAST(u.id AS CHAR)','u.username','u.name','u.email','u.ip','u.level','CAST(u.money AS CHAR)'],'/cpanel/users/list'],
        ['VPS','services.write',['tbl_cloudvps','users'],'tbl_cloudvps v JOIN users u ON u.id=v.user_id',
            "v.id, CONCAT('VPS #',v.id) AS title, CONCAT_WS(' | ',v.ip_address,u.username,v.status) AS detail",
            ['CAST(v.id AS CHAR)','v.ip_address','v.status','u.username','u.name'],'/cpanel/vps/history'],
        ['Hosting','services.write',['purchased_hosting','users'],'purchased_hosting h JOIN users u ON u.id=h.user_id',
            "h.id, h.domain_name AS title, CONCAT_WS(' | ',u.username,h.status) AS detail",
            ['CAST(h.id AS CHAR)','h.domain_name','h.email','h.status','u.username','u.name'],'/cpanel/hosting/history'],
        ['Cronjob','services.write',['tbl_cronjobs','users'],'tbl_cronjobs c JOIN users u ON u.id=c.user_id',
            "c.id, CONCAT('Cronjob #',c.id) AS title, CONCAT_WS(' | ',c.trans_id,u.username,c.status) AS detail",
            ['CAST(c.id AS CHAR)','c.trans_id',"SUBSTRING_INDEX(SUBSTRING_INDEX(SUBSTRING_INDEX(c.url,'?',1),'#',1),'@',-1)",'c.status','u.username'],'/cpanel/cronjob/history'],
        ['Nạp ngân hàng','finance.view',['invoices','users'],'invoices i LEFT JOIN users u ON u.id=i.user_id',
            "i.id, i.trans_id AS title, CONCAT_WS(' | ',i.description,u.username,i.amount) AS detail",
            ['CAST(i.id AS CHAR)','i.trans_id','i.description','i.payment_method','CAST(i.amount AS CHAR)','u.username','u.name','u.email'],'/cpanel/recharge'],
        ['Nạp thẻ','finance.view',['cards','users'],'cards c LEFT JOIN users u ON u.id=c.user_id',
            "c.id, CONCAT(c.telco,' #',c.id) AS title, CONCAT_WS(' | ',c.serial,u.username,c.status) AS detail",
            ['CAST(c.id AS CHAR)','c.telco','c.serial','c.status','CAST(c.amount AS CHAR)','u.username'],'/cpanel/recharge/card'],
        ['Biến động số dư','finance.view',['log_balance','users'],'log_balance b LEFT JOIN users u ON u.id=b.user_id',
            "b.id, b.content AS title, u.username AS detail",
            ['CAST(b.id AS CHAR)','b.content','u.username','u.name'],'/cpanel/transactions'],
        ['Mã giảm giá','coupon.write',['tbl_coupons'],'tbl_coupons c','c.id, c.code AS title, c.createdate AS detail',
            ['CAST(c.id AS CHAR)','c.code'],'/cpanel/coupons'],
        ['Mốc khuyến mãi','coupon.write',['promotions'],'promotions p',
            "p.id, CONCAT(p.amount,' VND') AS title, CONCAT(p.discount,'%') AS detail",
            ['CAST(p.id AS CHAR)','CAST(p.amount AS CHAR)','CAST(p.discount AS CHAR)'],'/cpanel/promotions'],
        ['Ticket','ticket.write',['tbl_tickets','users'],'tbl_tickets t LEFT JOIN users u ON u.id=t.user_id',
            "t.id, t.subject AS title, CONCAT_WS(' | ',u.username,t.status) AS detail",
            ['CAST(t.id AS CHAR)','t.subject','t.status','u.username','u.name'],'/cpanel/ticket'],
        ['Bài viết','content.write',['forum_posts','forum_categories','users'],
            'forum_posts p JOIN users u ON u.id=p.user_id JOIN forum_categories c ON c.id=p.category_id',
            "p.id, p.title AS title, CONCAT_WS(' | ',u.username,c.name) AS detail",
            ['CAST(p.id AS CHAR)','p.title','p.content','u.username','u.name','c.name'],'/cpanel/forum/posts'],
        ['Nhật ký','users.view',['logs','users'],'logs l LEFT JOIN users u ON u.id=l.user_id',
            "l.id, l.action AS title, CONCAT_WS(' | ',u.username,l.ip) AS detail",
            ['CAST(l.id AS CHAR)','l.action','l.ip','l.device','u.username'],'/cpanel/logs'],
    ];
    $sections = []; $total = 0;
    foreach ($sources as [$title,$permission,$required,$source,$select,$columns,$path]) {
        if (!vynx_admin_can($actor, $permission) || array_diff($required, $tables)) continue;
        $clauses = []; $params = [];
        vynx_search_text_filter($clauses, $params, $columns, $query);
        $where = implode(' AND ', $clauses);
        $count = (int)($db->get_row_safe("SELECT COUNT(*) AS total FROM $source WHERE $where", $params)['total'] ?? 0);
        if (!$count) continue;
        $rows = $db->get_list_safe("SELECT $select FROM $source WHERE $where ORDER BY id DESC LIMIT 5", $params);
        $sections[] = ['title'=>$title,'total'=>$count,'rows'=>$rows,'url'=>vynx_search_url($path, ['q'=>$query])];
        $total += $count;
    }
    return compact('query','sections','total');
}
