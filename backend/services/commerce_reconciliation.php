<?php
// VYNX-FEATURE: PAYMENT_RECONCILIATION | API chỉ đọc phát hiện khoản thiếu. Không giả lập webhook hoặc tự cộng tiền.
require_once __DIR__.'/commerce_payment.php';

function vynx_reconciliation_ready($db): bool {
    return (bool)$db->get_row_safe("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='commerce_reconciliation_observations' AND ENGINE='InnoDB'");
}
function vynx_reconciliation_uuid($value): string {
    if(!is_string($value)||!preg_match('/^[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}$/iD',$value))throw new InvalidArgumentException('Invalid provider identity');
    return strtolower($value);
}
function vynx_reconciliation_date($value): string {
    if(!is_string($value))throw new InvalidArgumentException('Invalid provider date');
    $date=DateTimeImmutable::createFromFormat('!Y-m-d H:i:s',$value,new DateTimeZone('Asia/Ho_Chi_Minh'));
    if(!$date||$date->format('Y-m-d H:i:s')!==$value)throw new InvalidArgumentException('Invalid provider date');
    return $value;
}

final class VynxSePayReadClient {
    private $transport;
    private string $token;
    private string $environment;
    public function __construct(string $token,string $environment='sandbox',?callable $transport=null){
        if(!in_array($environment,['sandbox','production'],true)||$token===''||preg_match('/[\r\n]/',$token))throw new InvalidArgumentException('Read-only API configuration required');
        $this->token=$token;$this->environment=$environment;$this->transport=$transport;
    }
    public function environment(): string {return $this->environment;}
    public function page(string $bank,string $from,string $to,int $page): array {
        vynx_reconciliation_uuid($bank);vynx_reconciliation_date($from);vynx_reconciliation_date($to);
        if($page<1||$page>1000||$from>$to)throw new InvalidArgumentException('Invalid reconciliation range');
        $host=$this->environment==='sandbox'?'userapi-sandbox.sepay.vn':'userapi.sepay.vn';
        $url='https://'.$host.'/v2/transactions?'.http_build_query(['bank_account_id'=>$bank,'transaction_date_from'=>$from,'transaction_date_to'=>$to,'transaction_date_sort'=>'asc','per_page'=>100,'page'=>$page]);
        if($this->transport)$response=($this->transport)($url);
        else{
            // URL cố định và không theo redirect: token chỉ tới đúng API SePay, không tới địa chỉ lấy từ payload.
            $curl=curl_init($url);
            curl_setopt_array($curl,[CURLOPT_HTTPGET=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>20,CURLOPT_RETURNTRANSFER=>true,CURLOPT_HTTPHEADER=>['Accept: application/json','Authorization: Bearer '.$this->token],CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS]);
            $body=curl_exec($curl);$http=curl_getinfo($curl,CURLINFO_HTTP_CODE);curl_close($curl);
            if(!is_string($body)||strlen($body)>2097152)throw new RuntimeException('Read-only API unavailable');
            $response=['status'=>$http,'body'=>$body];
        }
        if(($response['status']??0)===429)throw new RuntimeException('Read-only API rate limited; retry on next scheduled run');
        if(($response['status']??0)!==200)throw new RuntimeException('Read-only API request failed');
        $data=json_decode($response['body']??'',true,32,JSON_THROW_ON_ERROR);
        $pagination=$data['meta']['pagination']??null;
        if(($data['status']??'')!=='success'||!is_array($data['data']??null)||!array_is_list($data['data'])||count($data['data'])>100||!is_array($pagination)||($pagination['current_page']??null)!==$page||!is_bool($pagination['has_more']??null)||($pagination['has_more']&&!$data['data']))throw new RuntimeException('Incomplete API page; no successful scan recorded');
        return $data;
    }
}

final class VynxCommerceReconciliation {
    private $db;
    public function __construct($db){
        if(!vynx_reconciliation_ready($db))throw new RuntimeException('Reconciliation schema unavailable');
        $this->db=$db;
    }
    private function evidence(array $row,string $bank,array $receiving): array {
        $id=vynx_reconciliation_uuid($row['id']??null);
        if(vynx_reconciliation_uuid($row['bank_account_id']??null)!==$bank||($row['account_number']??null)!==$receiving['accountNumber']||strcasecmp((string)($row['bank_brand_name']??''),$receiving['gateway'])!==0)throw new InvalidArgumentException('Provider receiving account mismatch');
        $incoming=vynx_payment_vnd($row['amount_in']??null,0);$outgoing=vynx_payment_vnd($row['amount_out']??null,0);
        if($incoming===0&&$outgoing===0)throw new InvalidArgumentException('Missing provider amount');
        if(($incoming>0&&$outgoing>0)||!in_array($row['transfer_type']??null,['in','out'],true)||(($row['transfer_type']==='in')!==($incoming>0)))throw new InvalidArgumentException('Ambiguous provider direction');
        $memo=$row['transaction_content']??null;$ref=$row['reference_number']??null;
        if(!is_string($memo)||strlen($memo)>2000||!is_string($ref)||strlen($ref)>249)throw new InvalidArgumentException('Invalid provider evidence');
        // Không giữ số dư ngân hàng, tên người chuyển hoặc credential; chỉ lưu trường cần đối chiếu trong DB hạn chế quyền.
        return ['id'=>$id,'bank_account_id'=>$bank,'account_number'=>$receiving['accountNumber'],'bank_brand_name'=>$receiving['gateway'],'transaction_date'=>vynx_reconciliation_date($row['transaction_date']??null),'amount_in'=>$incoming,'amount_out'=>$outgoing,'transfer_type'=>$row['transfer_type'],'transaction_content'=>$memo,'reference_number'=>$ref];
    }
    public function observe(array $row,string $bank,string $environment): string {
        if(!in_array($environment,['sandbox','production'],true))throw new InvalidArgumentException('Invalid reconciliation environment');
        $bank=vynx_reconciliation_uuid($bank);$p=$this->evidence($row,$bank,vynx_payment_bank($this->db));
        $json=vynx_commerce_json($p);$hash=hash('sha256',$json);
        return $this->db->transaction(function()use($p,$hash,$json,$environment){
            $possible=null;$status=$p['transfer_type']==='out'?'ignored':'missing';
            if($status==='missing'&&$p['reference_number']!==''){
                $events=$this->db->get_list_safe('SELECT id,payload_json FROM commerce_payment_events WHERE bank_gateway=? AND bank_account=? AND bank_reference=? LIMIT 2',[$p['bank_brand_name'],$p['account_number'],$p['reference_number']]);
                // Dù trùng đủ trường vẫn chỉ là gợi ý. Reference ngân hàng không được đảm bảo duy nhất, UUID API khác ID webhook.
                if(count($events)===1){$q=json_decode($events[0]['payload_json'],true);if(is_array($q)&&($q['transferAmount']??null)===$p['amount_in']&&($q['transactionDate']??null)===$p['transaction_date']&&($q['content']??null)===$p['transaction_content']&&($q['transferType']??null)==='in'){$possible=(int)$events[0]['id'];$status='possible_match';}}
            }
            $this->db->query_safe('INSERT INTO commerce_reconciliation_observations(environment,provider_transaction_id,provider_bank_id,evidence_hash,evidence_json,amount,transaction_at,status,possible_event_id,first_seen_at,last_seen_at) VALUES(?,?,?,?,?,?,?,?,?,NOW(),NOW()) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)',[$environment,$p['id'],$p['bank_account_id'],$hash,$json,max($p['amount_in'],$p['amount_out']),$p['transaction_date'],$status,$possible]);
            $id=(int)$this->db->get_id_insert();$old=$this->db->get_row_safe('SELECT evidence_hash,status FROM commerce_reconciliation_observations WHERE id=? FOR UPDATE',[$id]);
            if(!hash_equals($old['evidence_hash'],$hash))$status='conflict';
            if($old['status']==='conflict')$status='conflict';
            $this->db->query_safe('UPDATE commerce_reconciliation_observations SET status=?,possible_event_id=?,last_seen_at=NOW() WHERE id=?',[$status,$status==='conflict'?null:$possible,$id]);
            return $status;
        });
    }
    public function scan(VynxSePayReadClient $client,string $bank,string $from,string $to,?callable $pause=null): array {
        $bank=vynx_reconciliation_uuid($bank);vynx_reconciliation_date($from);vynx_reconciliation_date($to);
        if($from>$to||strtotime($to)-strtotime($from)>7*86400)throw new InvalidArgumentException('Use reconciliation windows of at most seven days');
        // Một lượt quét cho mỗi bank/môi trường. Không giữ transaction SQL trong lúc gọi API.
        $lock='commerce-reconcile:'.substr(hash('sha256',$client->environment().$bank),0,40);
        if((int)$this->db->get_row_safe('SELECT GET_LOCK(?,0) acquired',[$lock])['acquired']!==1)throw new RuntimeException('Reconciliation scan busy');
        $summary=['rows'=>0,'missing'=>0,'possible_match'=>0,'conflict'=>0,'ignored'=>0,'pages'=>0];
        try{
            for($page=1;$page<=1000;$page++){
                if($page>1){if($pause)$pause();else usleep(400000);}
                $data=$client->page($bank,$from,$to,$page);
                foreach($data['data'] as $row){
                    if(!is_array($row))throw new InvalidArgumentException('Invalid API transaction');
                    $at=vynx_reconciliation_date($row['transaction_date']??null);if($at<$from||$at>$to)throw new InvalidArgumentException('API transaction outside requested window');
                    $status=$this->observe($row,$bank,$client->environment());$summary[$status]++;$summary['rows']++;
                }
                $summary['pages']=$page;
                if(!$data['meta']['pagination']['has_more']){
                    $this->heartbeat('ok',$summary);return $summary;
                }
            }
            throw new RuntimeException('Scan page limit reached; split the window');
        }catch(Throwable $error){$this->heartbeat('error',['error'=>get_class($error),'pages'=>$summary['pages']]);throw $error;}
        finally{$this->db->get_row_safe('SELECT RELEASE_LOCK(?) released',[$lock]);}
    }
    private function heartbeat(string $status,array $summary): void {
        $this->db->transaction(fn()=>$this->db->query_safe("INSERT INTO commerce_worker_heartbeats(worker_name,status,last_seen_at,last_success_at,summary_json) VALUES('commerce-reconciliation',?,NOW(),IF(?='ok',NOW(),NULL),?) ON DUPLICATE KEY UPDATE status=VALUES(status),last_seen_at=NOW(),last_success_at=IF(VALUES(status)='ok',NOW(),last_success_at),summary_json=VALUES(summary_json)",[$status,$status,vynx_commerce_json($summary)]));
    }
}
