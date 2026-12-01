<?php
namespace PragmaRX\Google2FA {
    final class Google2FA {
        // Deliberately fake OTP: tests controller boundaries, not cryptography.
        public function verifyKey($secret, $otp, $window = 0) { return $otp === '123456'; }
    }
}
namespace {
    if (!getenv('VYNX_NAV_FIXTURE_SOURCE') || !str_starts_with(basename(dirname(__DIR__, 2)), 'vynx-nav-')) {
        throw new RuntimeException('Isolated navigation fixture only');
    }
    session_start();
    define('VYNX_BASE_PATH', '');
    define('GOOGLE_APP_ID', 'fixture-only');
    define('GOOGLE_APP_SECRET', 'fixture-only');
    define('GOOGLE_APP_CALLBACK_URL', 'http://127.0.0.1/login/google');
    function vynx_url($path) { return $path; }
    require_once dirname(__DIR__) . '/services/functions.php';
    require_once dirname(__DIR__) . '/services/profile.php';
    require_once getenv('VYNX_NAV_FIXTURE_SOURCE') . '/tests/fixtures/checkout/google-stub.php';
    function vynx_password_verify_user($db, $user, $password, $upgrade) { return $password === 'fixture-password'; }
    function insert_log(...$args) {}
    function vynx_security_alert(...$args) {}
    function vynx_establish_authenticated_session($db, $owner, $source, $remember) {
        $_SESSION['auth_user_id'] = $owner['id'];
        unset($_SESSION['pending_2fa']);
    }
    final class NavigationFixtureDB {
        public function site($name) { return $name === 'status_captcha' ? '0' : ''; }
        public function get_row_safe($sql, $params) {
            $scenario = $_SESSION['scenario'] ?? 'normal';
            $owner = ['id' => 9, 'level' => 'user', 'username' => 'fixture', 'name' => 'Fixture User',
                'email' => 'checkout-demo-9@example.invalid', 'phone' => '0900111222', 'password' => 'unused',
                'banned' => $scenario === 'banned' ? 1 : 0, 'status_2fa' => $scenario === '2fa' ? 1 : 0,
                'token' => 'fixture-token', 'secretkey' => 'fixture-only', 'login_attempts' => 0];
            $owner['email_verified_hash'] = vynx_profile_email_hash($owner['email']);
            $owner['email_verified_at'] = '2026-12-01';
            if ($scenario === 'incomplete') $owner['phone'] = '';
            if (str_contains($sql, '`banned` = 0') && $owner['banned']) return false;
            return $owner;
        }
        public function update_safe(...$args) { return true; }
        public function update(...$args) { return true; }
        public function query_safe(...$args) { return true; }
    }
    $db = new NavigationFixtureDB();
    $user = !empty($_SESSION['auth_user_id']);
    $data_user = $user ? $db->get_row_safe('', []) : [];
}
