<?php
declare(strict_types=1);
defined('APP_BOOTSTRAPPED') || exit;

function auth_action(string $action): void
{
    global $pdo;
    $GLOBALS['auth_field_errors'] = [];

    if ($action === 'logout') {
        auth_remember_revoke_current();
        $_SESSION = [];
        session_regenerate_id(true);
        flash('Đã đăng xuất an toàn.');
        go('home');
    }

    if ($action === 'register') {
        if (user()) {
            go('home');
        }
        auth_rate_limit_check('register', 'ip');

        $name = trim((string)($_POST['name'] ?? ''));
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $phoneRaw = trim((string)($_POST['phone'] ?? ''));
        $phone = $phoneRaw !== '' ? auth_normalize_phone($phoneRaw) : '';
        $pw = (string)($_POST['password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');
        $acceptTerms = !empty($_POST['accept_terms']);

        $fieldErrors = [];
        if (utf8_len($name) < 2 || utf8_len($name) > 100) {
            $fieldErrors['name'] = 'Họ tên cần từ 2 đến 100 ký tự.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 120) {
            $fieldErrors['email'] = 'Địa chỉ email không hợp lệ.';
        }
        if ($phone !== '' && !auth_is_valid_vn_phone($phone)) {
            $fieldErrors['phone'] = 'Số điện thoại Việt Nam gồm 10 số (bắt đầu bằng 03, 05, 07, 08, 09).';
        }
        $pwError = auth_validate_password($pw);
        if ($pwError !== null) {
            $fieldErrors['password'] = $pwError;
        }
        if ($confirm === '' || $pw !== $confirm) {
            $fieldErrors['confirm_password'] = 'Mật khẩu xác nhận không trùng khớp.';
        }
        if (!$acceptTerms) {
            $fieldErrors['accept_terms'] = 'Bạn cần đồng ý Điều khoản sử dụng để đăng ký.';
        }

        if ($fieldErrors === []) {
            if (dbone('SELECT id FROM users WHERE email=?', [$email])) {
                $fieldErrors['email'] = 'Email này đã được đăng ký. Hãy đăng nhập hoặc khôi phục mật khẩu.';
            } elseif ($phone !== '' && dbone(
                "SELECT id FROM users WHERE REPLACE(REPLACE(REPLACE(COALESCE(phone,''),' ',''),'-',''),'.','') IN (?, ?)",
                [$phone, '+84' . substr($phone, 1)]
            )) {
                $fieldErrors['phone'] = 'Số điện thoại này đã được sử dụng cho tài khoản khác.';
            }
        }

        if ($fieldErrors !== []) {
            auth_rate_limit_hit('register', 'ip', 15, 3600, 900);
            $GLOBALS['auth_field_errors'] = $fieldErrors;
            throw new RuntimeException((string)reset($fieldErrors));
        }

        $pdo->beginTransaction();
        try {
            execsql(
                'INSERT INTO users(full_name, email, phone, password, role, status, email_verified_at)
                 VALUES(?, ?, ?, ?, "client", 1, NULL)',
                [$name, $email, $phone !== '' ? $phone : null, password_hash($pw, PASSWORD_DEFAULT)]
            );
            $newUserId = (int)$pdo->lastInsertId();
            $verify = auth_create_email_verification($newUserId, $email, $name);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        auth_rate_limit_hit('register', 'ip', 10, 3600, 900);
        $_SESSION['pending_verify_email'] = $email;
        flash(
            $verify['sent']
                ? 'Đăng ký thành công! Vui lòng kiểm tra email để xác thực tài khoản trước khi đăng nhập.'
                : 'Đăng ký thành công! Hãy xác thực email theo hướng dẫn bên dưới để kích hoạt tài khoản.'
        );
        go('verify_email');
    }

    if ($action === 'resend_verification') {
        if (user()) {
            go('home');
        }
        $email = strtolower(trim((string)($_POST['email'] ?? ($_SESSION['pending_verify_email'] ?? ($_SESSION['unverified_email'] ?? '')))));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 120) {
            throw new RuntimeException('Vui lòng nhập đúng địa chỉ email cần xác thực.');
        }
        auth_rate_limit_check('resend_verify', $email);
        auth_rate_limit_hit('resend_verify', $email, 5, 900, 900);

        $u = dbone('SELECT id, full_name, email, status, email_verified_at FROM users WHERE email=?', [$email]);
        if ($u && (int)$u['status'] === 1 && $u['email_verified_at'] === null) {
            auth_create_email_verification((int)$u['id'], (string)$u['email'], (string)$u['full_name']);
        }
        $_SESSION['pending_verify_email'] = $email;
        unset($_SESSION['unverified_email']);
        flash('Nếu tài khoản tồn tại và chưa xác thực, hệ thống đã gửi lại liên kết xác thực mới (hiệu lực 24 giờ).');
        go('verify_email');
    }

    if ($action === 'login') {
        if (user()) {
            go('home');
        }
        // Hỗ trợ cả tên trường mới "identifier" (Email hoặc SĐT) và tên cũ "email" để tương thích ngược.
        $rawIdentifier = trim((string)($_POST['identifier'] ?? ''));
        if ($rawIdentifier === '') {
            $rawIdentifier = trim((string)($_POST['email'] ?? ''));
        }
        $pw = (string)($_POST['password'] ?? '');
        $remember = !empty($_POST['remember']);
        $safeNext = auth_safe_next(is_string($_POST['next'] ?? null) ? $_POST['next'] : '');

        $fieldErrors = [];
        if ($rawIdentifier === '' || strlen($rawIdentifier) > 120) {
            $fieldErrors['identifier'] = 'Vui lòng nhập email hoặc số điện thoại.';
        }
        if ($pw === '') {
            $fieldErrors['password'] = 'Vui lòng nhập mật khẩu.';
        }
        if ($fieldErrors !== []) {
            $GLOBALS['auth_field_errors'] = $fieldErrors;
            throw new RuntimeException((string)reset($fieldErrors));
        }

        $isEmail = str_contains($rawIdentifier, '@');
        $lookupKey = $isEmail ? strtolower($rawIdentifier) : auth_normalize_phone($rawIdentifier);

        auth_rate_limit_check('login_ip', 'all');
        auth_rate_limit_check('login', $lookupKey);

        $u = null;
        if ($isEmail) {
            if (filter_var($lookupKey, FILTER_VALIDATE_EMAIL)) {
                $u = dbone('SELECT * FROM users WHERE email=? LIMIT 1', [$lookupKey]);
            }
        } elseif (auth_is_valid_vn_phone($lookupKey)) {
            $u = dbone(
                "SELECT * FROM users
                 WHERE REPLACE(REPLACE(REPLACE(COALESCE(phone,''),' ',''),'-',''),'.','') IN (?, ?)
                 LIMIT 1",
                [$lookupKey, '+84' . substr($lookupKey, 1)]
            );
        }

        // Luôn chạy password_verify với dummy hash khi user không tồn tại để chống timing attack.
        $pwValid = password_verify($pw, $u ? (string)$u['password'] : auth_dummy_hash());

        if (!$u || !$pwValid) {
            auth_rate_limit_hit('login_ip', 'all', 25, 900, 900);
            auth_rate_limit_hit('login', $lookupKey, 8, 900, 900);
            $GLOBALS['auth_field_errors'] = ['password' => 'Email/SĐT hoặc mật khẩu không chính xác.'];
            throw new RuntimeException('Email/SĐT hoặc mật khẩu không chính xác.');
        }

        if (!(int)$u['status']) {
            auth_rate_limit_hit('login', $lookupKey, 8, 900, 900);
            throw new RuntimeException('Tài khoản đang bị tạm khóa. Vui lòng liên hệ bộ phận hỗ trợ.');
        }

        if ($u['email_verified_at'] === null) {
            $_SESSION['unverified_email'] = (string)$u['email'];
            $_SESSION['pending_verify_email'] = (string)$u['email'];
            throw new RuntimeException('Tài khoản chưa xác thực email. Vui lòng xác thực email trước khi đăng nhập.');
        }

        auth_rate_limit_clear('login', $lookupKey);
        unset($_SESSION['unverified_email'], $_SESSION['pending_verify_email'], $_SESSION['demo_verify_link']);

        session_regenerate_id(true);
        $uid = (int)$u['id'];
        $_SESSION['uid'] = $uid;
        execsql('UPDATE users SET last_login_at=NOW(), last_login_ip=? WHERE id=?', [auth_client_ip(), $uid]);

        if ($remember) {
            auth_remember_issue($uid);
        } else {
            auth_remember_revoke_current();
        }

        flash('Đăng nhập thành công, chào mừng ' . $u['full_name'] . '!');
        if ($safeNext !== '' && !(str_starts_with($safeNext, 'admin.php') && $u['role'] !== 'admin')) {
            header('Location: ' . $safeNext, true, 303);
            exit;
        }
        go($u['role'] === 'admin' ? 'admin_dashboard' : ($u['role'] === 'vendor' ? 'vendor_dashboard' : 'home'));
    }

    if ($action === 'apply_vendor') {
        $u = need_role('client');
        if (vendor_of_user()) {
            throw new RuntimeException('Bạn đã có hồ sơ đăng ký gian hàng.');
        }
        $name = trim((string)($_POST['shop_name'] ?? ''));
        $address = trim((string)($_POST['address'] ?? ''));
        $capacity = trim((string)($_POST['capacity'] ?? ''));
        if (utf8_len($name) < 3 || utf8_len($name) > 150 || utf8_len($address) < 5 || utf8_len($address) > 255 || utf8_len($capacity) > 255) {
            throw new RuntimeException('Tên gian hàng, địa chỉ hoặc năng lực máy in không hợp lệ.');
        }
        execsql('INSERT INTO vendors(user_id,shop_name,address,printer_capacity,status) VALUES(?,?,?, ?, "pending")', [$u['id'], $name, $address, $capacity]);
        flash('Đã gửi hồ sơ. Admin sẽ duyệt trước khi bạn đăng hàng.');
        go('apply');
    }
}
