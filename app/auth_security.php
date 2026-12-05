<?php
declare(strict_types=1);
defined('APP_BOOTSTRAPPED') || exit;

const AUTH_REMEMBER_COOKIE = '3dph_remember';
const AUTH_REMEMBER_TTL = 2592000; // 30 ngày

function auth_send_security_headers(): void
{
    if (headers_sent()) {
        return;
    }
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

function auth_client_ip(): string
{
    $ip = is_string($_SERVER['REMOTE_ADDR'] ?? null) ? trim($_SERVER['REMOTE_ADDR']) : '';
    return ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP)) ? $ip : '127.0.0.1';
}

function auth_is_local(): bool
{
    $server = strtolower((string)($_SERVER['SERVER_NAME'] ?? ''));
    $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
    $hostOnly = explode(':', $host)[0] ?? '';
    return in_array($server, ['localhost', '127.0.0.1', '::1', ''], true)
        || in_array($hostOnly, ['localhost', '127.0.0.1', '::1', ''], true)
        || str_ends_with($hostOnly, '.test')
        || str_ends_with($hostOnly, '.local');
}

function auth_is_https(): bool
{
    return !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
}

function auth_base_url(): string
{
    $scheme = auth_is_https() ? 'https' : 'http';
    $host = (string)($_SERVER['HTTP_HOST'] ?? 'localhost');
    $dir = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/index.php'))), '/');
    return $scheme . '://' . $host . ($dir === '' ? '' : $dir);
}

/** Chỉ cho phép redirect nội bộ cùng ứng dụng, chặn Open Redirect. */
function auth_safe_next(?string $next): string
{
    if (!is_string($next)) {
        return '';
    }
    $next = trim($next);
    if ($next === '' || strlen($next) > 300 || preg_match('/[\r\n\0\\\\]/', $next)) {
        return '';
    }
    if (str_starts_with($next, '//') || preg_match('/^[a-z][a-z0-9+.-]*:/i', $next)) {
        return '';
    }
    if (!preg_match('/^(?:index\.php(?:\?.*)?|admin\.php(?:\?.*)?)$/', $next)) {
        return '';
    }
    // Tránh vòng lặp redirect quay lại các trang auth.
    if (preg_match('/[?&]page=(?:login|register|forgot_password|reset_password|verify_email)(?:&|$)/', $next)) {
        return '';
    }
    return $next;
}

function auth_normalize_phone(string $phone): string
{
    $digits = preg_replace('/[^0-9+]/', '', trim($phone)) ?? '';
    if (str_starts_with($digits, '+84')) {
        $digits = '0' . substr($digits, 3);
    } elseif (str_starts_with($digits, '84') && strlen($digits) === 11) {
        $digits = '0' . substr($digits, 2);
    }
    return $digits;
}

function auth_is_valid_vn_phone(string $phone): bool
{
    $norm = auth_normalize_phone($phone);
    return preg_match('/^0[35789][0-9]{8}$/', $norm) === 1;
}

/** Chính sách mật khẩu cho dự án thực tế: 8-128 ký tự, gồm chữ hoa, chữ thường, chữ số. */
function auth_validate_password(string $pw): ?string
{
    $len = strlen($pw);
    if ($len < 8 || $len > 128) {
        return 'Mật khẩu cần từ 8 đến 128 ký tự.';
    }
    if (!preg_match('/[a-z]/', $pw) || !preg_match('/[A-Z]/', $pw) || !preg_match('/[0-9]/', $pw)) {
        return 'Mật khẩu phải gồm ít nhất 1 chữ hoa, 1 chữ thường và 1 chữ số.';
    }
    $weak = ['password1', 'password123', 'admin123', 'qwerty123', '12345678a', 'abc12345', '3dprinthub1'];
    if (in_array(strtolower($pw), $weak, true)) {
        return 'Mật khẩu quá phổ biến, vui lòng chọn mật khẩu khó đoán hơn.';
    }
    return null;
}

/** Dummy bcrypt hash dùng cho timing-safe login khi tài khoản không tồn tại. */
function auth_dummy_hash(): string
{
    return '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
}

function auth_rate_bucket(string $scope, string $identifier): string
{
    return hash('sha256', $scope . '|' . auth_client_ip() . '|' . strtolower(trim($identifier)));
}

function auth_rate_limit_check(string $scope, string $identifier): void
{
    $bucket = auth_rate_bucket($scope, $identifier);
    $row = dbone(
        'SELECT locked_until, TIMESTAMPDIFF(SECOND, NOW(), locked_until) AS remain_sec FROM auth_rate_limits WHERE bucket=?',
        [$bucket]
    );
    if ($row && $row['locked_until'] !== null && (int)$row['remain_sec'] > 0) {
        $mins = max(1, (int)ceil(((int)$row['remain_sec']) / 60));
        throw new RuntimeException('Bạn thao tác quá nhiều lần. Vui lòng thử lại sau ' . $mins . ' phút.');
    }
}

function auth_rate_limit_hit(string $scope, string $identifier, int $maxAttempts = 8, int $windowSec = 900, int $lockSec = 900): void
{
    $bucket = auth_rate_bucket($scope, $identifier);
    $row = dbone(
        'SELECT attempts, TIMESTAMPDIFF(SECOND, window_started_at, NOW()) AS elapsed FROM auth_rate_limits WHERE bucket=?',
        [$bucket]
    );
    if (!$row || (int)$row['elapsed'] > $windowSec) {
        execsql(
            'REPLACE INTO auth_rate_limits(bucket, attempts, window_started_at, locked_until) VALUES(?, 1, NOW(), NULL)',
            [$bucket]
        );
        return;
    }
    $next = (int)$row['attempts'] + 1;
    if ($next >= $maxAttempts) {
        execsql(
            'UPDATE auth_rate_limits SET attempts=?, locked_until=DATE_ADD(NOW(), INTERVAL ? SECOND) WHERE bucket=?',
            [$next, $lockSec, $bucket]
        );
    } else {
        execsql('UPDATE auth_rate_limits SET attempts=? WHERE bucket=?', [$next, $bucket]);
    }
}

function auth_rate_limit_clear(string $scope, string $identifier): void
{
    execsql('DELETE FROM auth_rate_limits WHERE bucket=?', [auth_rate_bucket($scope, $identifier)]);
}

function auth_set_remember_cookie(string $value, int $expires): void
{
    if (headers_sent()) {
        return;
    }
    setcookie(AUTH_REMEMBER_COOKIE, $value, [
        'expires' => $expires,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => auth_is_https(),
    ]);
}

function auth_remember_issue(int $userId): void
{
    $selector = bin2hex(random_bytes(12));   // 24 hex chars
    $validator = bin2hex(random_bytes(32));  // 64 hex chars
    $hash = hash('sha256', $validator);
    $ua = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 250);
    $ip = auth_client_ip();

    // Giới hạn tối đa 5 thiết bị nhớ đăng nhập cho mỗi tài khoản.
    execsql('DELETE FROM auth_remember_tokens WHERE user_id=? AND expires_at < NOW()', [$userId]);
    $existing = dball('SELECT id FROM auth_remember_tokens WHERE user_id=? ORDER BY id DESC', [$userId]);
    if (count($existing) >= 5) {
        $dropIds = array_column(array_slice($existing, 4), 'id');
        if ($dropIds) {
            $in = implode(',', array_map('intval', $dropIds));
            execsql("DELETE FROM auth_remember_tokens WHERE id IN ($in)");
        }
    }

    execsql(
        'INSERT INTO auth_remember_tokens(user_id, selector, validator_hash, user_agent, ip_address, expires_at, last_used_at)
         VALUES(?, ?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL ? SECOND), NOW())',
        [$userId, $selector, $hash, $ua !== '' ? $ua : null, $ip, AUTH_REMEMBER_TTL]
    );
    auth_set_remember_cookie($selector . ':' . $validator, time() + AUTH_REMEMBER_TTL);
}

function auth_remember_revoke_current(): void
{
    $raw = $_COOKIE[AUTH_REMEMBER_COOKIE] ?? '';
    if (is_string($raw) && preg_match('/^([a-f0-9]{24}):([a-f0-9]{64})$/', $raw, $m)) {
        try {
            execsql('DELETE FROM auth_remember_tokens WHERE selector=?', [$m[1]]);
        } catch (Throwable) {
            // Bỏ qua nếu bảng chưa tồn tại
        }
    }
    unset($_COOKIE[AUTH_REMEMBER_COOKIE]);
    auth_set_remember_cookie('', time() - 3600);
}

function auth_remember_revoke_all(int $userId): void
{
    try {
        execsql('DELETE FROM auth_remember_tokens WHERE user_id=?', [$userId]);
    } catch (Throwable) {
        // Bỏ qua nếu bảng chưa tồn tại
    }
    auth_remember_revoke_current();
}

/** Tự động khôi phục phiên từ Remember-Me cookie và xoay vòng validator mỗi lần dùng. */
function auth_remember_consume(): ?int
{
    $raw = $_COOKIE[AUTH_REMEMBER_COOKIE] ?? '';
    if (!is_string($raw) || !preg_match('/^([a-f0-9]{24}):([a-f0-9]{64})$/', $raw, $m)) {
        return null;
    }
    [$selector, $validator] = [$m[1], $m[2]];
    $row = dbone(
        'SELECT t.id, t.user_id, t.validator_hash, u.status, u.email_verified_at
         FROM auth_remember_tokens t
         JOIN users u ON u.id = t.user_id
         WHERE t.selector = ? AND t.expires_at > NOW() LIMIT 1',
        [$selector]
    );
    if (!$row) {
        auth_remember_revoke_current();
        return null;
    }
    $userId = (int)$row['user_id'];
    if (!(int)$row['status'] || $row['email_verified_at'] === null) {
        auth_remember_revoke_current();
        return null;
    }
    if (!hash_equals((string)$row['validator_hash'], hash('sha256', $validator))) {
        // Nghi ngờ đánh cắp cookie: thu hồi toàn bộ token nhớ đăng nhập của tài khoản.
        auth_remember_revoke_all($userId);
        return null;
    }

    // Xoay validator mới để tránh replay attack.
    $newValidator = bin2hex(random_bytes(32));
    execsql(
        'UPDATE auth_remember_tokens
         SET validator_hash=?, ip_address=?, last_used_at=NOW(), expires_at=DATE_ADD(NOW(), INTERVAL ? SECOND)
         WHERE id=?',
        [hash('sha256', $newValidator), auth_client_ip(), AUTH_REMEMBER_TTL, (int)$row['id']]
    );
    auth_set_remember_cookie($selector . ':' . $newValidator, time() + AUTH_REMEMBER_TTL);
    session_regenerate_id(true);
    $_SESSION['uid'] = $userId;
    execsql('UPDATE users SET last_login_at=NOW(), last_login_ip=? WHERE id=?', [auth_client_ip(), $userId]);
    return $userId;
}

/** Gửi email HTML qua SMTP thuần PHP khi đã cấu hình SMTP_HOST; trả về false nếu chưa cấu hình. */
function auth_send_mail(string $to, string $subject, string $htmlBody): bool
{
    $host = trim((string)(getenv('SMTP_HOST') ?: ''));
    if ($host === '') {
        return false;
    }
    $port = (int)(getenv('SMTP_PORT') ?: 587);
    $user = (string)(getenv('SMTP_USER') ?: '');
    $pass = (string)(getenv('SMTP_PASS') ?: '');
    $from = trim((string)(getenv('SMTP_FROM') ?: ($user !== '' ? $user : 'no-reply@3dprinthub.vn')));
    $fromName = '3DPrintHub';

    $target = ($port === 465 ? 'ssl://' : '') . $host . ':' . $port;
    $fp = @stream_socket_client($target, $errno, $errstr, 8);
    if (!$fp) {
        error_log("3DPrintHub SMTP connect failed: $errno $errstr");
        return false;
    }
    stream_set_timeout($fp, 8);

    $read = static function () use ($fp): string {
        $resp = '';
        while (($line = fgets($fp, 515)) !== false) {
            $resp .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }
        return $resp;
    };
    $cmd = static function (string $c, int $expect) use ($fp, $read): bool {
        fwrite($fp, $c . "\r\n");
        $resp = $read();
        return str_starts_with($resp, (string)$expect);
    };

    try {
        if (!str_starts_with($read(), '220')) {
            return false;
        }
        if (!$cmd('EHLO ' . ($_SERVER['SERVER_NAME'] ?? 'localhost'), 250)) {
            return false;
        }
        if ($port === 587 && $cmd('STARTTLS', 220)) {
            if (!@stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                return false;
            }
            if (!$cmd('EHLO ' . ($_SERVER['SERVER_NAME'] ?? 'localhost'), 250)) {
                return false;
            }
        }
        if ($user !== '') {
            if (!$cmd('AUTH LOGIN', 334)
                || !$cmd(base64_encode($user), 334)
                || !$cmd(base64_encode($pass), 235)) {
                return false;
            }
        }
        if (!$cmd('MAIL FROM:<' . $from . '>', 250)
            || !$cmd('RCPT TO:<' . $to . '>', 250)
            || !$cmd('DATA', 354)) {
            return false;
        }
        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $headers = [
            'From: ' . $fromName . ' <' . $from . '>',
            'To: <' . $to . '>',
            'Subject: ' . $encodedSubject,
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
        ];
        $payload = implode("\r\n", $headers) . "\r\n\r\n" . chunk_split(base64_encode($htmlBody)) . "\r\n.";
        if (!$cmd($payload, 250)) {
            return false;
        }
        fwrite($fp, "QUIT\r\n");
        return true;
    } catch (Throwable $e) {
        error_log('3DPrintHub SMTP error: ' . $e->getMessage());
        return false;
    } finally {
        fclose($fp);
    }
}

/** Tạo token xác thực email 24h (SHA-256), gửi email nếu có SMTP hoặc lưu link fallback trên localhost. */
function auth_create_email_verification(int $userId, string $email, string $fullName): array
{
    $token = bin2hex(random_bytes(24));
    $hash = hash('sha256', $token);

    execsql('UPDATE email_verifications SET used_at=NOW() WHERE user_id=? AND used_at IS NULL', [$userId]);
    execsql(
        'INSERT INTO email_verifications(user_id, token_hash, expires_at) VALUES(?, ?, DATE_ADD(NOW(), INTERVAL 24 HOUR))',
        [$userId, $hash]
    );

    $relativeUrl = url('verify_email', ['token' => $token]);
    $absoluteUrl = auth_base_url() . '/' . $relativeUrl;
    $html = '<div style="font-family:sans-serif;line-height:1.6;color:#111">'
        . '<h2>Xác thực tài khoản 3DPrintHub</h2>'
        . '<p>Xin chào <strong>' . h($fullName) . '</strong>,</p>'
        . '<p>Nhấn vào nút bên dưới để kích hoạt tài khoản của bạn (liên kết có hiệu lực trong 24 giờ):</p>'
        . '<p><a href="' . h($absoluteUrl) . '" style="display:inline-block;padding:12px 20px;background:#6d4aff;color:#fff;text-decoration:none;border-radius:8px;font-weight:700">Xác thực Email</a></p>'
        . '<p>Nếu bạn không thực hiện yêu cầu này, hãy bỏ qua email.</p>'
        . '</div>';

    $sent = auth_send_mail($email, 'Xác thực email tài khoản 3DPrintHub', $html);
    if (!$sent && auth_is_local()) {
        $_SESSION['demo_verify_link'] = $relativeUrl;
    } else {
        unset($_SESSION['demo_verify_link']);
    }
    return ['sent' => $sent, 'url' => $relativeUrl];
}

function auth_consume_email_verification(string $token): ?array
{
    global $pdo;
    if ($token === '' || !ctype_xdigit($token) || strlen($token) < 32) {
        return null;
    }
    $hash = hash('sha256', $token);
    $pdo->beginTransaction();
    try {
        $row = dbone(
            'SELECT ev.id, ev.user_id, u.email, u.full_name, u.status
             FROM email_verifications ev
             JOIN users u ON u.id = ev.user_id
             WHERE ev.token_hash = ? AND ev.used_at IS NULL AND ev.expires_at >= NOW()
             FOR UPDATE',
            [$hash]
        );
        if (!$row || !(int)$row['status']) {
            $pdo->rollBack();
            return null;
        }
        execsql('UPDATE users SET email_verified_at = COALESCE(email_verified_at, NOW()) WHERE id=?', [(int)$row['user_id']]);
        execsql('UPDATE email_verifications SET used_at = NOW() WHERE user_id=? AND used_at IS NULL', [(int)$row['user_id']]);
        $pdo->commit();
        return $row;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}
