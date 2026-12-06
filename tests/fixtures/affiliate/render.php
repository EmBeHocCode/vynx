<?php
// Render the actual view with synthetic data only; never load application bootstrap/config.
if (PHP_SAPI !== 'cli' || !in_array($argv[1] ?? '', ['empty','populated','large'], true)) exit(64);
$root = dirname(__DIR__, 3);
$mode = $argv[1];
define('DOMAIN', 'https://vynx.test');
$data_user = ['id'=>7,'ref_click'=>12,'ref_money'=>$mode==='empty'?0:($mode==='large'?2147483647:24000),'ref_total_money'=>48000];
$_SESSION = ['csrf_token'=>'synthetic-only'];
function format_cash($value) { return number_format((float)$value, 0, ',', '.'); }
class AffiliateViewFixture {
    function num_rows($query) { return 3; }
    function site($key) { if ($key !== 'ck_ref') throw new RuntimeException('Unexpected setting'); return '20'; }
    function get_list($query) {
        global $mode;
        if ($mode==='empty') return [];
        return [
            ['created_at'=>'2026-12-06 10:00:00','reason'=>'Hoa hồng nạp ví - dữ liệu giả','sotienthaydoi'=>24000,'sotienhientai'=>24000],
            ['created_at'=>'2026-12-05 10:00:00','reason'=>'Chuyển về ví - dữ liệu giả','sotienthaydoi'=>-12000,'sotienhientai'=>0],
            ['created_at'=>'2026-12-04 10:00:00','reason'=>'<img src=x onerror="window.fixtureXss=true">'.str_repeat('W',100),'sotienthaydoi'=>1000,'sotienhientai'=>1000],
        ];
    }
}
$db = new AffiliateViewFixture();
$source = file_get_contents($root.'/frontend/pages/account/affiliate.php');
$position = strpos($source, '// Thống kê');
if ($position === false) throw new RuntimeException('View boundary changed');
$source = "<?php\n".substr($source, $position);
foreach ([
    "<?php require \$__vynxRoot.'/frontend/layouts/account/menu.php'; ?>",
    "<?php require_once realpath(\$_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/app/footer.php'); ?>",
] as $include) {
    if (substr_count($source, $include)!==1) throw new RuntimeException('Include boundary changed');
    $source = str_replace($include, '', $source);
}
if (preg_match('/\b(?:require|include)(?:_once)?\b/', $source)) throw new RuntimeException('Unexpected include');
eval('?>'.$source);
