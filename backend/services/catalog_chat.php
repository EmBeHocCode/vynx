<?php
declare(strict_types=1);

// A private worker can preload the pinned application helper from its services root.
if (!function_exists('vynx_bot_catalog_label')) require_once __DIR__.'/bot_public_catalog.php';

function vynx_catalog_chat_stock($db, string $kind, int $id): string
{
    return match (vynx_catalog_availability($db, $kind, $id)['availability']) {
        'available'=>'', 'out_of_stock'=>' (hết hàng)', 'maintenance'=>' (bảo trì)',
        default=>' (chưa xác minh còn hàng)'
    };
}

function vynx_catalog_chat_name($value): string
{
    $name = vynx_bot_catalog_label($value);
    if (!preg_match('~^[\p{L}\p{N}][\p{L}\p{M}\p{N} ()+_-]*$~uD', $name)) {
        throw new DomainException('Unsafe public label');
    }
    return $name;
}

// Never invoke the snapshot's default readers: they can contact WHM or the VPS provider.
function vynx_catalog_chat_vps($db, bool $demo): array
{
    $hidden = [];
    if ($demo) {
        $local = $db->get_row_safe("SHOW COLUMNS FROM `tbl_cloudvps_packages` LIKE 'local_catalog'");
        $filter = $local ? 'local_catalog=1' : 'product_id IN (900001,900002,900003)';
        $rows = [];
        foreach ($db->get_list_safe("SELECT product_id,name,cpu,ram,disk,price_1_month,status
            FROM tbl_cloudvps_packages WHERE status=1 AND $filter ORDER BY product_id LIMIT 101") as $row) {
            if ((int)$row['status'] !== 1) continue;
            $rows[] = ['id'=>$row['product_id'], 'name'=>$row['name'], 'cpu'=>$row['cpu'],
                'ram'=>$row['ram'], 'disk'=>$row['disk'], 'pricing'=>['monthly'=>['amount'=>$row['price_1_month']]]];
        }
    } else {
        $services = dirname((new ReflectionFunction('vynx_bot_catalog_label'))->getFileName());
        $cache = dirname($services, 2).'/upload/cache_vps_plans.json';
        if (!is_file($cache) || is_link($cache) || is_link(dirname($cache))) return [];
        $raw = @file_get_contents($cache, false, null, 0, 1048577);
        if ($raw === false || strlen($raw) > 1048576) return [];
        $rows = json_decode($raw, true, 24, JSON_THROW_ON_ERROR);
        if (!is_array($rows) || !array_is_list($rows) || count($rows)>100) return [];
        vynx_ai_readonly_catalog_timestamp($rows, $cache);
        $rows = vynx_sales_vps_plans($db, $rows);
        foreach ($db->get_list_safe('SELECT product_id,status FROM tbl_cloudvps_packages') as $row) {
            if ((int)$row['status'] !== 1) $hidden[(int)$row['product_id']] = true;
        }
    }
    if (count($rows)>100) return [];
    $visible = [];
    foreach ($rows as $row) {
        if (!is_array($row) || (!$demo && ($row['provider'] ?? '') === 'demo')) continue;
        $id = vynx_bot_catalog_id($row['id'] ?? null);
        if (isset($hidden[$id])) continue;
        if (isset($visible[$id])) return [];
        vynx_bot_catalog_number($row['pricing']['monthly']['amount'] ?? null, 2147483647);
        vynx_catalog_chat_name($row['name'] ?? null);
        $visible[$id] = $row;
    }
    $margin = $db->site('vps_profit_margin_percent') ?: 0;
    $normalized = vynx_ai_readonly_catalog_rows(array_values($visible), $margin, [], time(), $demo?'demo':'live');
    $plans = [];
    foreach ($normalized['plans'] as $p) {
        $plans[] = ['id'=>$p['id'],'name'=>$visible[$p['id']]['name'], 'price'=>$p['price'], 'ram'=>$p['ram'], 'cpu'=>$p['cpu'],
            'spec'=>"{$p['cpu']} vCPU, {$p['ram']} GB RAM, {$p['disk']} GB đĩa"];
    }
    return $plans;
}

function vynx_catalog_chat_hosting($db, ?string $mode, bool $demo): array
{
    // In provider mode the sales helper requires a current WHM listing. Local rows alone are not public.
    if ($mode === 'provider') return [];
    $filter = $mode === 'project' ? '' : ' AND whm_id=(SELECT id FROM whm_info WHERE status=1 ORDER BY id LIMIT 1)';
    $rows = $db->get_list_safe("SELECT id,name,status,package_name,price,disk_quota,bandwidth_limit
        FROM hosting_packages WHERE status=1$filter ORDER BY id LIMIT 101");
    if (count($rows)>100) return [];
    $plans = [];
    foreach ($rows as $row) {
        if ((int)$row['status'] !== 1 || (!$demo && str_starts_with($row['package_name'], 'vynx_demo_'))) continue;
        $id = vynx_bot_catalog_id($row['id']);
        if (isset($plans[$id])) return [];
        $disk = vynx_bot_catalog_number($row['disk_quota'], 1000000000);
        $bw = vynx_bot_catalog_bandwidth($row['bandwidth_limit'] ?? null);
        $plans[$id] = ['id'=>$id,'name'=>vynx_catalog_chat_name($row['name']),
            'price'=>(int)ceil(vynx_bot_catalog_number($row['price'], 2147483647)),
            'spec'=>"$disk MB đĩa".($bw === null ? '' : ", $bw MB băng thông")];
    }
    return array_values($plans);
}

function vynx_catalog_chat_excluded(string $text): bool
{
    if (preg_match('/\b(?:canh bao|bao nhieu (?:don|khach|nguoi|vps da)|dang hoat dong|da ban|gia han|doanh so|doanh nghiep cua|sap het han|het han|dang chay|dang co loi|su dung bao nhieu|bao nhieu khach|da cap|kiem duyet|danh gia|thang truoc|thang nay|doanh thu|nguoi that|nhan vien|khong duoc|nhan ho tro)\b/', $text)) return true;
    if (preg_match('/\b(?:mua|thue|dang ky|dat hang|dat goi|dat truoc|checkout|order)\b/', $text)
        && !preg_match('/\b(?:tu van|nen mua|nen thue|nen chon|bao nhieu|bang gia|so sanh|gia nao)\b/', $text)) return true;
    if (preg_match('/\b(?:bao mat|mat khau|bao loi|khong the|khong thay|khong nhan|khong co|bi mat|bi treo|qua tai|treo may|ho tro ky thuat|dang nhap|nguoi mua|da dat|mua goi nay|dang ky giup|chinh sua|cap nhat|thay doi|them goi|ngung|dung dich vu|quan ly|xu ly|xac minh|chi tiet don|con han|tu dong gia han|trang thai|gia nhan vien|goi cuoc|goi dien|goi ham|goi api|goi url|goi mon|goi ten|goi la)\b/', $text)) return true;
    return (bool)preg_match('~https?://|[@<>]|\b(?:admin|cpanel|khach hang|nguoi dung|tai khoan|quyen|mat khau|token|api|otp|ip|ssh|rdp|ticket|don hang|ma don|hoa don|giao dich|thanh toan|chuyen khoan|da mua|da tra|da nap|nap tien|tru tien|hoan tien|so du|doanh thu|thong ke|bao cao|loi nhuan|gia von|gia nhap|noi bo|an goi|ton kho|lich su|cua (?:toi|minh|em|anh|chi|khach)|dang dung|dang thue|da thue|loi|su co|khong (?:vao|truy cap|ket noi|chay|hoat dong|duoc)|chua (?:nhan|co|cap)|hong|cham|lag|sap|down|offline|mat ket noi|het han|gia han|nang cap|reset|reboot|restart|khoi dong|doi gia|sua|xoa|huy|tat|khoa|kich hoat|tao|cap phat|cai dat|dat mua|chot|mua (?:ho|giup|cho|ngay)|thue (?:ho|giup|cho|ngay))\b~', $text);
}

function vynx_catalog_chat_kinds(string $text): array
{
    $kinds = [];
    if (preg_match('/\b(?:vps|may chu ao|cheap nat|nat)(?:\b|\d)/', $text)) $kinds[] = 'vps';
    if (preg_match('/\b(?:hosting|web host|host)\b/', $text)) $kinds[] = 'hosting';
    if (preg_match('/\bcron ?jobs?\b/', $text)) $kinds[] = 'cronjob';
    return $kinds;
}

/** History is caller-scoped, oldest first. Only customer turns supply hints, never prices or reply text. */
function vynx_catalog_chat_reply($db, string $message, array $history=[]): ?string
{
    if (!$db || strlen($message)>2000 || !mb_check_encoding($message, 'UTF-8')) return null;
    $text = vynx_ai_readonly_normalize($message);
    if ($text === '' || vynx_catalog_chat_excluded($text)) return null;
    $kinds = vynx_catalog_chat_kinds($text);
    $generic = preg_match('/\b(?:danh muc|catalog|bang gia|cac goi|goi nao|nhung goi|ban gi|san pham (?:nao|gi)|dich vu (?:nao|gi)|co (?:cac )?goi gi)\b/', $text);
    $compare = preg_match('/\b(?:so sanh|so voi|khac nhau|khac gi|vs|chenh lech|nao re hon)\b/', $text);
    $intent = $compare || preg_match('/\b(?:gia|bao nhieu|goi|re nhat|dat nhat|tu van|de xuat|nen chon|cau hinh|thong so|ram|cpu|vcpu|dung luong|bang thong|ngan sach|bao tien|co nhung|co ban|ban khong|nao re)\b/', $text);
    $budget = vynx_ai_readonly_budget($text);
    $previous = '';
    if ($compare || (!$kinds && ($generic || $intent || $budget || preg_match('/\b(?:hai goi|re hon|manh hon|thi sao)\b/', $text)))) {
        foreach (array_reverse(array_slice($history,-12)) as $turn) {
            if (!is_array($turn) || !in_array($turn['role'] ?? $turn['speaker'] ?? $turn['sender'] ?? '', ['user','customer'],true)) continue;
            $body = $turn['content'] ?? $turn['message'] ?? $turn['text'] ?? null;
            if (!is_string($body) || strlen($body)>2000 || !mb_check_encoding($body,'UTF-8')) break;
            $prior = vynx_ai_readonly_normalize($body);
            if ($prior === $text) continue;
            if (vynx_catalog_chat_excluded($prior)) break;
            $priorKinds = vynx_catalog_chat_kinds($prior);
            if ($priorKinds) {
                if (!$kinds) $kinds = $priorKinds;
                if ($kinds === $priorKinds) $previous = $prior;
                break;
            }
            if (!preg_match('/\b(?:goi|re hon|so sanh|gia|ram|cpu|thi sao)\b/', $prior)) break;
        }
    }
    // Inventory counts and monitoring belong to the authorized cPanel tools.
    if (preg_match('/\b(?:bao nhieu|so luong|tong so|may) (?:vps|hosting)\b|\b(?:canh bao|kiem tra he thong|chua hoan tat|dang xu ly)\b/', $text)) return null;
    $nat = preg_match('/\bnat(?:\b|\d)/', $text.' '.$previous);
    $byName = !$kinds && !$generic && ($intent || preg_match('/^[a-z]+\d{1,3}[?! .]*$/',$text));
    if ($byName) $kinds = ['vps','hosting'];
    if (!$kinds && $generic) $kinds = ['vps','hosting','cronjob'];
    if (!$kinds || (!$intent && !$generic && !$budget && !$previous && !$nat && !$byName
        && !preg_match('/^(?:cloud )?(?:vps|hosting|cron ?job)(?: [a-z0-9+-]+){0,2}[?!. ]*$/', $text))) return null;

    $sections = [];
    $matchedName = false;
    if ($nat || $generic && in_array('vps',$kinds,true)) {
        try {
            if (!function_exists('vynx_upcoming_vps_catalog')) require_once __DIR__.'/upcoming_vps.php';
            $preview = [];
            preg_match('/\bnat\s*(\d{1,2})\b/', $text, $match);
            foreach (vynx_upcoming_vps_catalog() as $p) {
                if (isset($match[1]) && $p['sku'] !== 'planned-nat-'.$match[1]) continue;
                if ($budget && $p['monthly_vnd'] > $budget) continue;
                $preview[]=$p['name'].': '.number_format($p['monthly_vnd'],0,',','.').'đ, '.$p['vcpu'].' vCPU, '.
                    vynx_upcoming_vps_ram($p['ram_mb']).' RAM, '.$p['ssd_gb'].' GB SSD';
            }
            if ($preview) $sections[]="VPS dùng chung IPv4 qua NAT, chưa mở bán. Giá dự kiến/tháng:\n".implode("\n", $preview);
        } catch (Throwable $e) {
            if ($nat) $sections[]='Mình chưa xác minh được thông tin các gói NAT.';
        }
        if ($nat && !$compare && count($kinds)===1) return isset($sections[0]) ? mb_substr($sections[0],0,1800,'UTF-8') : 'Chưa thấy gói NAT khớp yêu cầu.';
    }
    foreach ($kinds as $kind) {
        if ($kind === 'cronjob') {
            try { $disabled = (string)$db->site('cronjob_status') === '0'; }
            catch (Throwable $e) { $disabled = false; }
            $sections[] = $disabled ? 'Cronjob: đang tạm ngừng đăng ký.'
                : "Cronjob dùng để gọi URL theo lịch. Mình chưa có giá máy chủ đã xác minh trong chat. Xem tại https://vynxcloud.me/cronjob";
            continue;
        }
        $label = $kind === 'vps' ? 'VPS' : 'Hosting';
        $url = "https://vynxcloud.me/home?tab=$kind";
        try {
            $mode = vynx_sales_mode($db);
            $presentation = defined('VYNX_PRESENTATION_MODE') && VYNX_PRESENTATION_MODE;
            if ($presentation && $mode === 'provider') throw new DomainException();
            if ($kind === 'vps') {
                $provider = vynx_sales_provider($db, $db->site('vps_external_enabled') === '0' ? 'demo' : ($db->site('vps_provider_mode') ?: 'live'));
                if (!in_array($provider,['demo','live'],true)) throw new DomainException();
                $demo = $presentation || $provider === 'demo';
                $plans = vynx_catalog_chat_vps($db,$demo);
            } else {
                $demo = vynx_hosting_demo_enabled($db);
                $plans = vynx_catalog_chat_hosting($db,$mode,$demo);
            }
            if (!$plans || $mode !== vynx_sales_mode($db)) throw new DomainException();
        } catch (Throwable $e) {
            if (!$byName) $sections[] = "$label: mình chưa xác minh được bảng giá hiện tại. Xem tại $url";
            continue;
        }
        $named = [];
        foreach ([$text,$previous] as $query) {
            foreach ($plans as $index=>$plan) {
                $alias = preg_replace('/^(?:(?:vynx|cloud|hosting|vps) +)+/', '', vynx_ai_readonly_normalize($plan['name']));
                if (strlen($alias)>=2 && preg_match('/(?<![a-z0-9])'.preg_quote($alias,'/').'(?![a-z0-9])/', $query)) $named[$index] = $plan;
            }
            if ($named && (!$compare || count($named)>=2)) break;
        }
        if ($byName && !$named) continue;
        if ($named) { $plans = $named; $matchedName=true; }
        preg_match('/\b(\d{1,4})\s*(?:gb|g)?\s*ram\b|\bram\s*(\d{1,4})\s*(?:gb|g)?\b/', $text, $ram);
        preg_match('/\b(\d{1,3})\s*v?cpu\b/', $text, $cpu);
        $plans = array_filter($plans, static fn($p)=> (!$budget || $p['price'] <= $budget)
            && ($kind !== 'vps' || (($p['ram'] >= (int)($ram[2] ?? $ram[1] ?? 0)) && ($p['cpu'] >= (int)($cpu[1] ?? 0)))));
        usort($plans, static fn($a,$b)=>$a['price'] <=> $b['price']);
        if (!$plans) { $sections[] = "$label: chưa thấy gói khớp yêu cầu trong danh mục. $url"; continue; }
        if (str_contains($text,'dat nhat')) $plans = array_reverse($plans);
        $lines = [$label.' · giá niêm yết/tháng, trước ưu đãi:'];
        $limit = count($kinds)>1 ? 4 : 8;
        if (!$compare && preg_match('/\b(?:re nhat|dat nhat)\b/',$text)) $limit=1;
        foreach (array_slice($plans,0,$limit) as $plan) {
            try { $stock = vynx_catalog_chat_stock($db,$kind,$plan['id']); }
            catch (Throwable $e) { $stock=' (chưa xác minh còn hàng)'; }
            $lines[] = $plan['name'].$stock.': '.number_format($plan['price'],0,',','.').'đ, '.$plan['spec'];
        }
        if ($compare && count($plans)===2) {
            $difference = abs($plans[1]['price'] - $plans[0]['price']);
            $lines[] = 'Chênh lệch: '.number_format($difference,0,',','.').'đ/tháng.';
        }
        if (count($plans)>$limit) $lines[] = 'Đang hiển thị '.$limit.'/'.count($plans).' gói.';
        $sections[] = implode("\n",$lines)."\n".$url;
    }
    if ($byName && !$matchedName) return null;
    $reply = implode("\n\n",$sections);
    return mb_strlen($reply,'UTF-8') <= 1900 ? $reply : 'Mình có thể lọc theo tên gói và ngân sách tháng. Bạn muốn xem gói nào?';
}
