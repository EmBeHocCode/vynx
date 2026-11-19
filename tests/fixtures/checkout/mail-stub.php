<?php
namespace PHPMailer\PHPMailer;
// Chỉ nạp bởi autoload của bản sao test. Không mở socket, không gửi email ra ngoài.
#[\AllowDynamicProperties]
class PHPMailer
{
    private string $recipient = '';
    public function __construct($exceptions = false) {}
    public function isSMTP() {}
    public function isHTML($html = true) {}
    public function setFrom($email, $name = '') {}
    public function addAddress($email, $name = '') { $this->recipient = $email; }
    public function addCustomHeader($name, $value = '') {}
    public function send(): bool
    {
        $database = (string)getenv('VYNX_HTTP_TEST_DATABASE');
        if (!preg_match('/^vynx_test_http_[a-f0-9]{16}$/D',$database)) throw new \RuntimeException('Isolated mail fixture required');
        $db = new \mysqli('localhost',getenv('VYNX_TEST_DB_USER') ?: 'root',getenv('VYNX_TEST_DB_PASSWORD') ?: '',$database);
        $db->set_charset('utf8mb4');
        $statement=$db->prepare('INSERT INTO test_mailbox (recipient,subject,body) VALUES (?,?,?)');
        $subject=(string)$this->Subject;$body=(string)$this->Body;
        $statement->bind_param('sss',$this->recipient,$subject,$body);$statement->execute();
        return true;
    }
}
