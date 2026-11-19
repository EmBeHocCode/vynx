<?php
// Chỉ được chép vào fixture mail đơn hàng; không có cURL hoặc kết nối nhà cung cấp.
class AgencyAPI
{
    public function getCronServers(): array
    {
        return ['error'=>0,'data'=>[['id'=>1,'name'=>'Fixture Cron','price'=>10000]]];
    }
    public function createCronjob(array $params): array
    {
        global $db,$data_user;
        $db->insert_safe('test_provider_calls',['user_id'=>(int)$data_user['id'],'operation'=>'cron-create','params'=>'{}','scenario'=>'fixture']);
        if($db->site('fixture_scenario')==='rejected')return ['error'=>1,'message'=>'Fixture rejection'];
        return ['error'=>0,'data'=>['trans_id'=>'fixture-cron-'.bin2hex(random_bytes(8))]];
    }
}
