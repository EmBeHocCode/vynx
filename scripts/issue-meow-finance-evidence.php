<?php
// Chỉ dành cho người vận hành tin cậy chạy qua CLI. Không gắn script này vào route HTTP.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
$args = getopt('', ['admin:', 'invoice:', 'action:', 'amount:', 'refund-key:', 'confirmed']);
if (!array_key_exists('confirmed',$args)) {
    fwrite(STDERR,"No change made. Use --confirmed only after reviewing the original financial case.\n"); exit(1);
}
require_once dirname(__DIR__) . '/backend/bootstrap/init.php';
require_once dirname(__DIR__) . '/backend/services/ai_finance.php';
try {
    if (!vynx_ai_finance_ready($db)) throw new RuntimeException('Install the additive finance migration first');
    $admin = ['id'=>vynx_ai_finance_int($args['admin'] ?? null)];
    $id = $db->transaction(static function ($db) use ($admin,$args) {
        vynx_ai_finance_engines($db);
        $actor = vynx_ai_finance_actor($db,$admin,true);
        if ($actor['level'] !== 'admin') throw new VynxAiFinanceDenied('An active human administrator is required');
        if (isset($args['refund-key'])) {
            if (!is_string($args['refund-key']) || isset($args['invoice']) || isset($args['action']) || isset($args['amount'])) throw new InvalidArgumentException('Choose one evidence type');
            $id = vynx_ai_finance_issue($db,'vps_rejection',$args['refund-key'],'refund',0,(int)$actor['id']);
        } else {
            if (!in_array($args['action'] ?? '',['credit','debit'],true)) throw new InvalidArgumentException('Only signed credit/debit corrections are supported');
            $id = vynx_ai_finance_issue($db,'correction',(string)vynx_ai_finance_int($args['invoice'] ?? null),$args['action'],vynx_ai_finance_int($args['amount'] ?? null),(int)$actor['id']);
        }
        vynx_ai_finance_audit($db,(int)$actor['id'],'evidence_issued',null,$db->get_row_safe('SELECT * FROM vynx_ai_finance_evidence WHERE id=?',[$id]));
        return $id;
    });
    echo 'Evidence ID: ' . $id . "\nNo balance was changed.\n";
} catch (Throwable $error) {
    fwrite(STDERR,'Evidence not issued (' . get_class($error) . "). No balance was changed.\n"); exit(1);
}
