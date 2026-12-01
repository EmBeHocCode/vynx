<?php
declare(strict_types=1);

require dirname(__DIR__) . '/backend/services/google_auth_security.php';
require dirname(__DIR__) . '/backend/services/auth_email.php';
require dirname(__DIR__) . '/backend/services/auth_security.php';

final class GoogleProfileFixture
{
    public function __construct(private $verified, private string $id, private string $email, private string $name) {}
    public function getVerifiedEmail() { return $this->verified; }
    public function getId(): string { return $this->id; }
    public function getEmail(): string { return $this->email; }
    public function getName(): string { return $this->name; }
}

final class ResetIssueFixture
{
    public array $user = ['id' => 7, 'password_reset_digest' => null, 'password_reset_requested_at' => null, 'password_reset_expires_at' => null];

    public function query_safe(string $sql, array $params = []): bool
    {
        if (!str_starts_with($sql, 'UPDATE `users` SET `otp` = NULL')) return false;
        if ((int)$params[3] !== (int)$this->user['id']) return false;
        $cutoff = strtotime((string)$params[4]);
        if (!empty($this->user['password_reset_requested_at']) && strtotime((string)$this->user['password_reset_requested_at']) > $cutoff) return false;
        $this->user['password_reset_digest'] = $params[0];
        $this->user['password_reset_requested_at'] = $params[1];
        $this->user['password_reset_expires_at'] = $params[2];
        return true;
    }

    public function update_safe(string $table, array $data, string $where, array $params = []): bool
    {
        if ($table !== 'users' || (int)$params[0] !== (int)$this->user['id'] || !hash_equals((string)$this->user['password_reset_digest'], (string)$params[1])) return false;
        $this->user = array_replace($this->user, $data);
        return true;
    }
}

$checks = [];
$profile = vynx_google_verified_profile(new GoogleProfileFixture(true, '1234567890', 'User@Example.com', 'Người dùng'));
$checks['verified Google profile is normalized'] = $profile === ['id' => '1234567890', 'email' => 'user@example.com', 'name' => 'Người dùng'];
foreach ([false, null, 0, '0'] as $unverified) {
    try { vynx_google_verified_profile(new GoogleProfileFixture($unverified, '123', 'user@example.com', 'User')); $rejected = false; }
    catch (InvalidArgumentException $error) { $rejected = true; }
    $checks['unverified Google profile rejected: ' . var_export($unverified, true)] = $rejected;
}
try { vynx_google_verified_profile(['verifiedEmail' => true, 'id' => 'bad id', 'email' => 'user@example.com', 'name' => 'User']); $checks['invalid Google subject rejected'] = false; }
catch (InvalidArgumentException $error) { $checks['invalid Google subject rejected'] = true; }
$checks['Google login decision preserves ban and 2FA'] = vynx_google_login_decision(['banned' => 1, 'status_2fa' => 1]) === 'banned'
    && vynx_google_login_decision(['banned' => 0, 'status_2fa' => 1]) === '2fa'
    && vynx_google_login_decision(['banned' => 0, 'status_2fa' => 0]) === 'authenticate';

$resetUrl = vynx_password_reset_url('https://vynx.example/', str_repeat('a', 64));
$emailHtml = vynx_render_password_reset_email('Vynx <script>', 'https://vynx.example/logo.png', '#58CC02', $resetUrl . '?x=<tag>');
$checks['reset URL is canonical and token constrained'] = $resetUrl === 'https://vynx.example/reset-password/' . str_repeat('a', 64);
$checks['reset email escapes authored values and contains no remote tracking image'] = !str_contains($emailHtml, '<script>') && !str_contains($emailHtml, '<tag>') && !str_contains($emailHtml, 'notificationx') && str_contains($emailHtml, '60 phút');

$resetDb = new ResetIssueFixture();
$issued = vynx_issue_password_reset($resetDb, 7);
$second = vynx_issue_password_reset($resetDb, 7);
$wrongCancel = vynx_cancel_password_reset($resetDb, 7, str_repeat('f', 64));
$rightCancel = vynx_cancel_password_reset($resetDb, 7, (string)$issued['digest']);
$checks['reset issuance is atomic, rate-limited and cancellation is digest-scoped'] = ($issued['status'] ?? '') === 'issued'
    && preg_match('/^[a-f0-9]{64}$/', (string)$issued['token'])
    && ($second['status'] ?? '') === 'rate_limited'
    && !$wrongCancel && $rightCancel && $resetDb->user['password_reset_digest'] === null;

$googleController = file_get_contents(dirname(__DIR__) . '/backend/controllers/client/google.php');
$forgotController = file_get_contents(dirname(__DIR__) . '/backend/controllers/client/forgotpasword.php');
$setTokenPosition = strpos($googleController, '$client->setAccessToken($token)');
$expiryPosition = strpos($googleController, '$client->isAccessTokenExpired()');
$checks['OAuth token is installed before expiry validation'] = $setTokenPosition !== false && $expiryPosition !== false && $setTokenPosition < $expiryPosition;
$checks['OAuth state, email collision and 2FA are enforced'] = str_contains($googleController, 'hash_equals($expectedState, $receivedState)')
    && str_contains($googleController, "WHERE `email` = ? LIMIT 1")
    && str_contains($googleController, "\$loginDecision === '2fa'")
    && str_contains($googleController, "vynx_url('/verify/'")
    && preg_match("/header\('Location: '\.vynx_url\('\/verify\/'[^;]+;\s*exit;/s", $googleController);
$checks['reset response does not disclose account existence'] = !str_contains($forgotController, 'Email này không tồn tại') && str_contains($forgotController, '$genericSuccess');
$checks['reset email is rendered locally and failed delivery revokes only its digest'] = !str_contains($forgotController, "file_get_contents(DOMAIN")
    && str_contains($forgotController, 'vynx_render_password_reset_email')
    && str_contains($forgotController, 'vynx_cancel_password_reset($db, (int)$getUser[\'id\'], $tokenDigest)');

foreach ($checks as $name => $passed) {
    echo ($passed ? 'PASS: ' : 'FAIL: ') . $name . PHP_EOL;
}
exit(in_array(false, $checks, true) ? 1 : 0);
