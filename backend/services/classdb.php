<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;


function getRowRealtime($table, $id, $row)
{
    global $db;
    return $db->get_row("SELECT * FROM `$table` WHERE `id` = '$id' ")[$row] ?? '';
}
function getRowUser($id, $row)
{
    global $db;
    return $db->get_row("SELECT * FROM `users` WHERE `id` = '$id' ")[$row] ?? 'NULL';
}
function rechargeBankMonth()
{
    global $db;
    return format_cash($db->get_row("SELECT SUM(amount) as total FROM invoices WHERE YEAR(FROM_UNIXTIME(create_time)) = " . date('Y') . " AND MONTH(FROM_UNIXTIME(create_time)) = " . date('m') . "")['total'] ?? 0);
}
function rechargeBankWeekday()
{
    global $db;
    return format_cash($db->get_row("SELECT SUM(amount) AS total_amount FROM invoices WHERE create_time >= UNIX_TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY)) AND create_time < UNIX_TIMESTAMP(DATE_ADD(DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY), INTERVAL 7 DAY))")['total_amount'] ?? 0);
}
function rechargeBankDay()
{
    global $db;
    return format_cash($db->get_row("SELECT SUM(amount) AS total_amount FROM invoices WHERE DATE(FROM_UNIXTIME(create_time)) = CURDATE();")['total_amount'] ?? 0);
}
function usersTotal()
{
    global $db;
    return format_cash($db->get_row("SELECT COUNT(id) as total FROM users")['total'] ?? 0);
}
function usersMonthTotal()
{
    global $db;
    return format_cash($db->get_row("SELECT COUNT(id) as total FROM users WHERE YEAR(create_date) = " . date('Y') . " AND MONTH(create_date) = " . date('m') . "")['total'] ?? 0);
}
function usersDayTotal()
{
    global $db;
    return format_cash($db->get_row("SELECT COUNT(id) as total FROM users WHERE DATE(create_date) = CURDATE();")['total'] ?? 0);
}
function revenueTotal()
{
    global $db;
    return format_cash($db->get_row("SELECT
        COALESCE((SELECT SUM(amount) FROM invoices), 0)
        + COALESCE((SELECT SUM(price) FROM cards WHERE status = 'completed'), 0) AS total_amount")['total_amount'] ?? 0);
}
function revenueMonthTotal()
{
    global $db;
    return format_cash($db->get_row("SELECT
        COALESCE((SELECT SUM(amount) FROM invoices WHERE YEAR(FROM_UNIXTIME(create_time)) = " . date('Y') . " AND MONTH(FROM_UNIXTIME(create_time)) = " . date('m') . "), 0)
        + COALESCE((SELECT SUM(price) FROM cards WHERE status = 'completed' AND YEAR(update_date) = " . date('Y') . " AND MONTH(update_date) = " . date('m') . "), 0) AS total")['total'] ?? 0);
}
function revenueDayTotal()
{
    global $db;
    return format_cash($db->get_row("SELECT
        COALESCE((SELECT SUM(amount) FROM invoices WHERE DATE(FROM_UNIXTIME(create_time)) = CURDATE()), 0)
        + COALESCE((SELECT SUM(price) FROM cards WHERE status = 'completed' AND DATE(update_date) = CURDATE()), 0) AS total_amount")['total_amount'] ?? 0);
}
function checkCoupon($coupon, $user_id, $total_money)
{
    global $db;
    $coupon = Anti_xss($coupon);
    // check coupon có tồn tại hay không
    if ($coupon = $db->get_row("SELECT * FROM `tbl_coupons` WHERE `code` = '" . $coupon . "' AND `min` <= $total_money AND `max` >= $total_money AND `used` < `amount` ")) {
        // chek số lượng còn hay không
        if ($coupon['used'] < $coupon['amount']) {
            // check đã dùng hay chưa
            if (!$db->get_row("SELECT * FROM `tbl_coupon_used` WHERE `coupon_id` = '" . $coupon['id'] . "' AND `user_id` = '" . $user_id . "' ")) {
                return $coupon['discount'];
            }
            return false;
        }
        return false;
    }
    return false;
}
function checkPromotion($amount){
    global $db;
    foreach($db->get_list("SELECT * FROM `promotions` WHERE `amount` <= '$amount' ORDER by `amount` DESC ") as $promotion){
        $received = $amount + $amount * $promotion['discount'] / 100;
        return $received;
    }
    return $amount;
}
function insert_log($user_id, $reason)
{
    global $db;
    $db->insert("logs", [
        'user_id' => $user_id,
        'ip' => myip(),
        'device' => $_SERVER['HTTP_USER_AGENT'],
        'create_date' => gettime(),
        'action' => $reason,
    ]);
}
function RemoveCredits($user_id, $amount, $reason)
{
    global $db;
    $db->insert("log_balance", array(
        'money_before' => getRowUser($user_id, 'money'),
        'money_change' => $amount,
        'money_after' => getRowUser($user_id, 'money') - $amount,
        'time' => gettime(),
        'content' => $reason,
        'user_id' => $user_id
    ));
    $isRemove = $db->tru("users", "money", $amount, " `id` = '$user_id' ");
    if ($isRemove) {
        return true;
    } else {
        return false;
    }
}
function PlusCredits($user_id, $amount, $reason)
{
    global $db;
    $db->insert("log_balance", array(
        'money_before' => getRowUser($user_id, 'money'),
        'money_change' => $amount,
        'money_after' => getRowUser($user_id, 'money') + $amount,
        'time' => gettime(),
        'content' => $reason,
        'user_id' => $user_id
    ));
    $isPlus = $db->cong("users", "money", $amount, " `id` = '$user_id' ");
    if ($isPlus) {
        return true;
    } else {
        return false;
    }
}
function Banned($user_id, $reason)
{
    global $db;
    $db->insert("logs", [
        'user_id' => $user_id,
        'ip' => myip(),
        'device' => $_SERVER['HTTP_USER_AGENT'],
        'created_at' => gettime(),
        'action' => $reason,
    ]);
    $db->update("users", array(
        'banned' => 1
    ), "id = '" . $user_id . "' ");
}
function addRef($user_id, $price, $note = '')
{
    global $db;
    if ($db->site('status_ref') != 1) {
        return false;
    }
    $getUser = $db->get_row(" SELECT * FROM `users` WHERE `id` = '$user_id' ");
    if ($getUser['ref_id'] != 0) {
        //check ip
        if (getRowUser($getUser['ref_id'], 'ip') == $getUser['ip']) {
            return false;
        }
        $ck = $db->site('ck_ref');
        if (getRowUser($getUser['ref_id'], 'ref_ck') != 0) {
            $ck = getRowUser($getUser['ref_id'], 'ref_ck');
        }
        $price = $price * $ck / 100;
        $db->cong('users', 'ref_money', $price, " `id` = '" . $getUser['ref_id'] . "' ");
        $db->cong('users', 'ref_total_money', $price, " `id` = '" . $getUser['ref_id'] . "' ");
        $db->cong('users', 'ref_amount', $price, " `id` = '" . $getUser['ref_id'] . "' ");
        $db->insert('log_ref', [
            'user_id'       => $getUser['ref_id'],
            'reason'        => $note,
            'sotientruoc'   => getRowUser($getUser['ref_id'], 'ref_money') - $price,
            'sotienthaydoi' => $price,
            'sotienhientai' => getRowUser($getUser['ref_id'], 'ref_money'),
            'created_at'    => gettime()
        ]);
        return true;
    }
    return false;
}
function pusher($username = null, $data_array = null)
{
    global $db;
    $pushdata = $db->get_row("SELECT * FROM `tb_pusher` ORDER BY RAND() LIMIT 1");
    $options = array(
        'cluster' => $pushdata['pusher_cluster'],
        'useTLS' => true
    );
    $pusher = new Pusher\Pusher(
        $pushdata['pusher_key'],
        $pushdata['pusher_secret'],
        (int)$pushdata['pusher_app_id'],
        $options
    );
    return $pusher->trigger($username, 'realtime', $data_array);
}
function whereInvoicePending($payment_method, $amount)
{
    global $db;
    return $db->get_list(
        "SELECT * FROM `invoices` WHERE 
        `status` = 0 AND 
        `payment_method` = '$payment_method' AND 
        `pay` <= '$amount' AND 
        `fake` = 0
        ORDER BY id DESC "
    );
}
function insetLog($user_id, $reason)
{
    global $db;
    $db->insert("logs", [
        'user_id'       => $user_id,
        'ip'            => myip(),
        'device'        => $_SERVER['HTTP_USER_AGENT'],
        'create_date'    => gettime(),
        'action'        => $reason
    ]);
}
function sendCSM($mail_nhan, $ten_nhan, $chu_de, $noi_dung, $bcc = '', $path = '')
{
    global $db;
    $smtp = vynx_smtp_config($db);
    if ($smtp['enabled'] && $smtp['username'] !== '' && $smtp['password'] !== '') {
        $mail = new PHPMailer();
        $mail->SMTPDebug = 0;
        $mail->Debugoutput = "html";
        $mail->isSMTP();
        $mail->Host = $smtp['host'];
        $mail->SMTPAuth = true;
        $mail->Username = $smtp['username'];
        $mail->Password = $smtp['password'];
        $mail->SMTPSecure = $smtp['encryption'];
        $mail->SMTPAutoTLS = $smtp['encryption'] !== '';
        $mail->Port = $smtp['port'];
        $mail->setFrom($db->site('email_smtp'), $bcc);
        $mail->addAddress($mail_nhan, $ten_nhan);
        if ($path !== '') $mail->addAttachment($path);
        $mail->addReplyTo($db->site('email_smtp'), $bcc);
        $mail->isHTML(true);
        $mail->Subject = $chu_de;
        $mail->Body    = $noi_dung;
        $mail->CharSet = 'UTF-8';
        $send = $mail->send();
        return $send;
    }
    return false;
}
function uploadAndSaveOption($inputName, $optionKey) {
    global $db;
    $file = $_FILES[$inputName] ?? null;
    if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return 'skipped';
    }

    if (!check_img($inputName)) {
        return 'invalid';
    }

    $rand = random('0123456789QWERTYUIOPASDGHJKLZXCVBNM', rand(5,10));
    $ext = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
    $destination_path = dirname(__DIR__, 2);
    $theme_dir = $destination_path . '/upload/theme';

    if (!is_dir($theme_dir)) {
        mkdir($theme_dir, 0755, true);
    }

    $uploads_dir_audio = $theme_dir . '/' . $rand . '.' . $ext;
    $uploads_dir = '/upload/theme/' . $rand . '.' . $ext;
    $tmp_name = $file['tmp_name'];
    $addlogo = move_uploaded_file($tmp_name, $uploads_dir_audio);
    if ($addlogo) {
        $db->update('options', [
            'value'  => $uploads_dir
        ], " `key` = '$optionKey' ");

        return 'uploaded';
    }

    return 'failed';
}
function sendMessAdmin($my_text)
{
    if ($my_text != "") {
        return sendMessTelegram($my_text);
    }
    return false;
}
function sendMessUser($my_text,$user_id)
{
    if ($my_text != "") {
        return sendMessTelegramUser($my_text,$user_id);
    }
    return false;
}
function sendMessTelegramUser($my_text, $user_id)
{
    global $db;
    if(!$checkUser = $db->get_row("select * from `users` where `id` = '{$user_id}'")){
        return false;
    }
    if ($checkUser['telegram_id'] == "") {
        return false;
    }
    if ($checkUser['telegram_token'] == "") {
        return false;
    }
    if ($my_text == "") {
        return false;
    }
    if ($checkUser['status_telegram']  == 2 && $checkUser['telegram_token'] != "" && $checkUser['telegram_id'] != "") {
        $telegram_url = "https://api.telegram.org/bot" . $checkUser['telegram_token'] . "/sendMessage";
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $telegram_url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query(["chat_id" => $checkUser['telegram_id'], "text" => $my_text, "parse_mode" => "HTML"]));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $response = curl_exec($ch);
        curl_close($ch);
        return $response;
    }
    return false;
}
function sendMessTelegram($my_text, $token = "", $chat_id = "")
{
    global $db;
    if ($chat_id == "") {
        $chat_id = $db->site("telegram_chat_id");
    }
    if ($token == "") {
        $token = $db->site("telegram_token");
    }
    if ($my_text == "") {
        return false;
    }
    if ($db->site("telegram_status") == 1 && $token != "" && $chat_id != "") {
        $telegram_url = "https://api.telegram.org/bot" . $token . "/sendMessage";
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $telegram_url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query(["chat_id" => $chat_id, "text" => $my_text, "parse_mode" => "HTML"]));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $response = curl_exec($ch);
        curl_close($ch);
        return $response;
    }
    return false;
}
function getPrice($quantity) {
    global $db;
    $price = 0;
    $combos = $db->get_list("SELECT * FROM `price_combos` ORDER BY quantity_limit ASC");
    foreach ($combos as $combo) {
        if ($quantity <= $combo['quantity_limit']) {
            $price = $combo['price'];
            break;
        }
    }
    if ($price == 0 && !empty($combos)) {
        $price = end($combos)['price'];
    }
    return $price;
}
function napthe($telco, $amount, $serial, $pin, $trans_id)
{
    global $db;
    $partner_id = $db->site("card_partner_id");
    $partner_key = $db->site("card_partner_key");
    $url =  $db->site("card_url_api") . "?sign=" . md5($partner_key . $pin . $serial) . "&telco=" . $telco . "&code=" . $pin . "&serial=" . $serial . "&amount=" . $amount . "&request_id=" . $trans_id . "&partner_id=" . $partner_id . "&command=charging";
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $data = curl_exec($ch);
    curl_close($ch);
    return json_decode($data, true);
}
