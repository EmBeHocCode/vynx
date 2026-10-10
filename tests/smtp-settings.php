<?php
namespace PHPMailer\PHPMailer {
    class PHPMailer {
        public static array $instances = [];
        public static bool $result = true;
        public $SMTPDebug, $Debugoutput, $Host, $SMTPAuth, $Username, $Password, $SMTPSecure, $SMTPAutoTLS, $Port, $Subject, $Body, $CharSet;
        public array $attachments = [];
        public function __construct() { self::$instances[] = $this; }
        public function isSMTP() {}
        public function setFrom($email, $name) {}
        public function addAddress($email, $name) {}
        public function addAttachment($path) { $this->attachments[] = $path; }
        public function addReplyTo($email, $name) {}
        public function isHTML($enabled) {}
        public function send() { return self::$result; }
    }
}
namespace {
    require dirname(__DIR__) . '/backend/services/site_settings.php';
    require dirname(__DIR__) . '/backend/services/classdb.php';
    set_error_handler(static function ($severity, $message) { throw new \ErrorException($message, 0, $severity); });
    $db = new class {
        public array $values = ['smtp_status' => '1', 'smtp_host' => 'mail.example.test', 'smtp_encryption' => 'ssl', 'smtp_port' => '465', 'email_smtp' => 'test@example.test', 'pass_email_smtp' => 'test-only-password'];
        public function site($key) { return $this->values[$key] ?? null; }
    };
    $checks = [];
    $checks['enabled configured mail returns mock delivery result'] = sendCSM('to@example.test', 'Test', 'Subject', 'Body') === true;
    $mail = \PHPMailer\PHPMailer\PHPMailer::$instances[0];
    $checks['mail transport uses saved host/SSL/465'] = $mail->Host === 'mail.example.test' && $mail->SMTPSecure === 'ssl' && $mail->Port === 465;
    $checks['empty attachment path is not attached'] = $mail->attachments === [];
    \PHPMailer\PHPMailer\PHPMailer::$result = false;
    $checks['delivery failure is not reported as success'] = sendCSM('to@example.test', 'Test', 'Subject', 'Body') === false;
    $db->values['smtp_encryption'] = '';
    sendCSM('to@example.test', 'Test', 'Subject', 'Body');
    $checks['unencrypted selection disables automatic TLS'] = !\PHPMailer\PHPMailer\PHPMailer::$instances[2]->SMTPAutoTLS;
    $before = count(\PHPMailer\PHPMailer\PHPMailer::$instances);
    $db->values['smtp_status'] = '0';
    $checks['disabled SMTP never opens transport'] = sendCSM('to@example.test', 'Test', 'Subject', 'Body') === false && count(\PHPMailer\PHPMailer\PHPMailer::$instances) === $before;
    foreach ($checks as $name => $passed) echo ($passed ? 'PASS: ' : 'FAIL: ') . $name . PHP_EOL;
    exit(in_array(false, $checks, true) ? 1 : 0);
}
