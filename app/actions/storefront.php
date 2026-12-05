<?php
declare(strict_types=1);
defined('APP_BOOTSTRAPPED') || exit;

function storefront_post_text(string $key, string $default = ''): string
{
    $v = $_POST[$key] ?? $default;
    return is_string($v) ? trim($v) : '';
}

function storefront_action(string $action): void
{
    global $pdo;

    /* ===== 1. QUÊN MẬT KHẨU & ĐẶT LẠI MẬT KHẨU ===== */
    if ($action === 'forgot_password') {
        if (user()) {
            go('home');
        }
        $email = strtolower(storefront_post_text('email'));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 120) {
            throw new RuntimeException('Email không hợp lệ.');
        }
        auth_rate_limit_check('forgot_password', $email);
        auth_rate_limit_hit('forgot_password', $email, 5, 900, 900);
        $u = dbone('SELECT id, full_name, status FROM users WHERE email=?', [$email]);
        if ($u && (int)$u['status'] === 1) {
            $token = bin2hex(random_bytes(24));
            $hash = hash('sha256', $token);
            execsql('INSERT INTO password_resets(user_id, token_hash, expires_at) VALUES(?, ?, DATE_ADD(NOW(), INTERVAL 30 MINUTE))', [(int)$u['id'], $hash]);
            $relLink = url('reset_password', ['token' => $token]);
            $absLink = auth_base_url() . '/' . $relLink;
            $sent = auth_send_mail(
                $email,
                'Đặt lại mật khẩu tài khoản 3DPrintHub',
                '<div style="font-family:sans-serif;line-height:1.6;color:#111">'
                . '<h2>Yêu cầu đặt lại mật khẩu</h2>'
                . '<p>Xin chào <strong>' . h((string)$u['full_name']) . '</strong>,</p>'
                . '<p>Nhấn vào nút dưới đây để đặt mật khẩu mới (hiệu lực 30 phút):</p>'
                . '<p><a href="' . h($absLink) . '" style="display:inline-block;padding:12px 20px;background:#6d4aff;color:#fff;text-decoration:none;border-radius:8px;font-weight:700">Đặt lại mật khẩu</a></p>'
                . '</div>'
            );
            if (!$sent && auth_is_local()) {
                $_SESSION['demo_reset_link'] = $relLink;
            }
        }
        flash('Nếu email tồn tại trong hệ thống, liên kết đặt lại mật khẩu (hiệu lực 30 phút) đã được tạo.');
        go('forgot_password');
    }

    if ($action === 'reset_password') {
        if (user()) {
            go('home');
        }
        $token = storefront_post_text('token');
        $pw = (string)($_POST['password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');
        if ($token === '' || !ctype_xdigit($token) || strlen($token) < 32) {
            throw new RuntimeException('Liên kết đặt lại mật khẩu không hợp lệ.');
        }
        $pwError = auth_validate_password($pw);
        if ($pwError !== null) {
            throw new RuntimeException($pwError);
        }
        if ($pw !== $confirm) {
            throw new RuntimeException('Xác nhận mật khẩu mới không trùng khớp.');
        }
        $hash = hash('sha256', $token);
        $pdo->beginTransaction();
        try {
            $row = dbone(
                'SELECT * FROM password_resets WHERE token_hash=? AND used_at IS NULL AND expires_at >= NOW() FOR UPDATE',
                [$hash]
            );
            if (!$row) {
                throw new RuntimeException('Liên kết đặt lại mật khẩu đã hết hạn hoặc đã được sử dụng.');
            }
            execsql('UPDATE users SET password=?, email_verified_at=COALESCE(email_verified_at, NOW()) WHERE id=?', [password_hash($pw, PASSWORD_DEFAULT), (int)$row['user_id']]);
            execsql('UPDATE password_resets SET used_at=NOW() WHERE id=?', [(int)$row['id']]);
            $pdo->commit();
            auth_remember_revoke_all((int)$row['user_id']);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        unset($_SESSION['demo_reset_link']);
        flash('Đã đặt lại mật khẩu thành công. Bạn có thể đăng nhập bằng mật khẩu mới.');
        go('login');
    }

    /* ===== 2. HỒ SƠ CÁ NHÂN, ĐỔI MẬT KHẨU & SỔ ĐỊA CHỈ ===== */
    if ($action === 'profile_update') {
        $u = need_login();
        $name = storefront_post_text('full_name');
        $phone = storefront_post_text('phone');
        if (utf8_len($name) < 2 || utf8_len($name) > 100) {
            throw new RuntimeException('Họ tên cần từ 2 đến 100 ký tự.');
        }
        if ($phone !== '' && !preg_match('/^[+0-9 .-]{8,20}$/D', $phone)) {
            throw new RuntimeException('Số điện thoại không hợp lệ.');
        }
        execsql('UPDATE users SET full_name=?, phone=? WHERE id=?', [$name, $phone !== '' ? $phone : null, (int)$u['id']]);
        flash('Đã cập nhật thông tin hồ sơ.');
        go('account', ['tab' => 'profile']);
    }

    if ($action === 'password_change') {
        $u = need_login();
        $current = (string)($_POST['current_password'] ?? '');
        $next = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');
        $row = dbone('SELECT password FROM users WHERE id=?', [(int)$u['id']]);
        if (!$row || !password_verify($current, (string)$row['password'])) {
            throw new RuntimeException('Mật khẩu hiện tại không chính xác.');
        }
        $pwError = auth_validate_password($next);
        if ($pwError !== null) {
            throw new RuntimeException($pwError);
        }
        if ($next !== $confirm) {
            throw new RuntimeException('Mật khẩu xác nhận không trùng nhau.');
        }
        execsql('UPDATE users SET password=? WHERE id=?', [password_hash($next, PASSWORD_DEFAULT), (int)$u['id']]);
        auth_remember_revoke_all((int)$u['id']);
        session_regenerate_id(true);
        flash('Đã đổi mật khẩu thành công.');
        go('account', ['tab' => 'profile']);
    }

    if ($action === 'address_save') {
        $u = need_login();
        $label = storefront_post_text('label', 'Nhà riêng');
        $name = storefront_post_text('receiver_name');
        $phone = storefront_post_text('receiver_phone');
        $address = storefront_post_text('address');
        $isDefault = !empty($_POST['is_default']) ? 1 : 0;
        if (utf8_len($label) < 1 || utf8_len($label) > 60) {
            $label = 'Địa chỉ nhận hàng';
        }
        if (utf8_len($name) < 2 || utf8_len($name) > 100 || !preg_match('/^[+0-9 .-]{8,20}$/D', $phone)
            || utf8_len($address) < 10 || utf8_len($address) > 255) {
            throw new RuntimeException('Hãy nhập đúng người nhận, số điện thoại và địa chỉ (tối thiểu 10 ký tự).');
        }
        $uid = (int)$u['id'];
        $existingCount = (int)(dbone('SELECT COUNT(*) AS c FROM user_addresses WHERE user_id=?', [$uid])['c'] ?? 0);
        if ($existingCount >= 10) {
            throw new RuntimeException('Bạn chỉ có thể lưu tối đa 10 địa chỉ giao hàng.');
        }
        if ($existingCount === 0) {
            $isDefault = 1;
        }
        $pdo->beginTransaction();
        try {
            if ($isDefault) {
                execsql('UPDATE user_addresses SET is_default=0 WHERE user_id=?', [$uid]);
            }
            execsql(
                'INSERT INTO user_addresses(user_id, label, receiver_name, receiver_phone, address, is_default) VALUES(?, ?, ?, ?, ?, ?)',
                [$uid, $label, $name, $phone, $address, $isDefault]
            );
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        flash('Đã lưu địa chỉ giao hàng mới.');
        go('account', ['tab' => 'addresses']);
    }

    if ($action === 'address_default') {
        $u = need_login();
        $aid = positive_int($_POST['address_id'] ?? 0);
        $uid = (int)$u['id'];
        $owned = dbone('SELECT id FROM user_addresses WHERE id=? AND user_id=?', [$aid, $uid]);
        if (!$owned) {
            throw new RuntimeException('Không tìm thấy địa chỉ.');
        }
        $pdo->beginTransaction();
        try {
            execsql('UPDATE user_addresses SET is_default=0 WHERE user_id=?', [$uid]);
            execsql('UPDATE user_addresses SET is_default=1 WHERE id=? AND user_id=?', [$aid, $uid]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        flash('Đã đặt địa chỉ mặc định.');
        go('account', ['tab' => 'addresses']);
    }

    if ($action === 'address_delete') {
        $u = need_login();
        $aid = positive_int($_POST['address_id'] ?? 0);
        execsql('DELETE FROM user_addresses WHERE id=? AND user_id=?', [$aid, (int)$u['id']]);
        flash('Đã xóa địa chỉ.');
        go('account', ['tab' => 'addresses']);
    }

    /* ===== 3. ĐÁNH GIÁ SẢN PHẨM (REVIEWS) ===== */
    if ($action === 'review_save') {
        $u = need_login();
        $pid = positive_int($_POST['product_id'] ?? 0);
        $rating = positive_int($_POST['rating'] ?? 0, 5);
        $comment = storefront_post_text('comment');
        if (utf8_len($comment) < 3 || utf8_len($comment) > 1000) {
            throw new RuntimeException('Nhận xét cần từ 3 đến 1000 ký tự.');
        }
        $p = public_product($pid);
        if (!$p) {
            throw new RuntimeException('Không tìm thấy sản phẩm đang bán.');
        }
        if (!user_can_review_product((int)$u['id'], $pid)) {
            throw new RuntimeException('Bạn chỉ có thể đánh giá sau khi có đơn hàng hoàn tất chứa sản phẩm này.');
        }
        execsql(
            'INSERT INTO reviews(user_id, product_id, rating, comment) VALUES(?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE rating=VALUES(rating), comment=VALUES(comment), created_at=NOW()',
            [(int)$u['id'], $pid, $rating, $comment]
        );
        $vendorOwner = dbone('SELECT user_id FROM vendors WHERE id=?', [(int)$p['vendor_id']]);
        if ($vendorOwner && (int)$vendorOwner['user_id'] !== (int)$u['id']) {
            notify_user(
                (int)$vendorOwner['user_id'],
                'Đánh giá mới ' . $rating . '★ cho sản phẩm',
                $u['full_name'] . ' đã đánh giá "' . $p['name'] . '"',
                url('product', ['id' => $pid]) . '#reviews'
            );
        }
        flash('Cảm ơn bạn! Đánh giá đã được ghi nhận.');
        go('product', ['id' => $pid]);
    }

    /* ===== 4. YÊU THÍCH (WISHLIST) ===== */
    if ($action === 'wishlist_toggle') {
        $u = need_login();
        $pid = positive_int($_POST['product_id'] ?? 0);
        $p = public_product($pid);
        if (!$p) {
            throw new RuntimeException('Sản phẩm không tồn tại hoặc đã ngừng bán.');
        }
        $uid = (int)$u['id'];
        if (is_wishlisted($uid, $pid)) {
            execsql('DELETE FROM wishlists WHERE user_id=? AND product_id=?', [$uid, $pid]);
            flash('Đã bỏ sản phẩm khỏi danh sách yêu thích.');
        } else {
            execsql('INSERT IGNORE INTO wishlists(user_id, product_id) VALUES(?, ?)', [$uid, $pid]);
            flash('Đã thêm vào danh sách yêu thích.');
        }
        $returnTo = storefront_post_text('return_to');
        if ($returnTo === 'wishlist') {
            go('account', ['tab' => 'wishlist']);
        }
        go('product', ['id' => $pid]);
    }

    /* ===== 5. THÔNG BÁO (NOTIFICATIONS) ===== */
    if ($action === 'notification_read') {
        $u = need_login();
        $nid = positive_int($_POST['notification_id'] ?? 0, PHP_INT_MAX);
        $row = dbone('SELECT link FROM notifications WHERE id=? AND user_id=?', [$nid, (int)$u['id']]);
        execsql('UPDATE notifications SET is_read=1 WHERE id=? AND user_id=?', [$nid, (int)$u['id']]);
        if ($row && is_string($row['link']) && str_starts_with($row['link'], 'index.php?')) {
            header('Location: ' . $row['link'], true, 303);
            exit;
        }
        go('account', ['tab' => 'notifications']);
    }

    if ($action === 'notifications_read_all') {
        $u = need_login();
        execsql('UPDATE notifications SET is_read=1 WHERE user_id=? AND is_read=0', [(int)$u['id']]);
        flash('Đã đánh dấu tất cả thông báo là đã đọc.');
        go('account', ['tab' => 'notifications']);
    }

    /* ===== 6. ĐƠN HÀNG: XÁC NHẬN ĐÃ NHẬN, KHIẾU NẠI, MUA LẠI ===== */
    if ($action === 'order_confirm_received') {
        $u = need_login();
        $oid = positive_int($_POST['order_id'] ?? 0);
        $pdo->beginTransaction();
        try {
            $o = dbone('SELECT * FROM orders WHERE id=? AND user_id=? FOR UPDATE', [$oid, (int)$u['id']]);
            if (!$o || $o['order_status'] !== 'shipping') {
                throw new RuntimeException('Chỉ có thể xác nhận đã nhận đối với đơn đang giao hàng.');
            }
            execsql(
                "UPDATE orders SET order_status='completed', completed_at=NOW(), buyer_confirmed_at=NOW() WHERE id=?",
                [$oid]
            );
            if ($o['payment_method'] === 'cod') {
                execsql(
                    'INSERT IGNORE INTO cod_collections(order_id, collected_by, note) VALUES(?, ?, ?)',
                    [$oid, (int)$u['id'], 'Khách hàng xác nhận đã nhận hàng COD.']
                );
            }
            payout_record_completed_order($o);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        $vendorOwner = dbone('SELECT user_id FROM vendors WHERE id=?', [(int)$o['vendor_id']]);
        if ($vendorOwner) {
            notify_user(
                (int)$vendorOwner['user_id'],
                'Khách đã xác nhận nhận đơn ' . $o['order_code'],
                'Đơn hàng đã hoàn tất và ghi nhận doanh thu đối soát.',
                url('vendor_orders')
            );
        }
        flash('Đã xác nhận nhận hàng thành công! Bạn có thể đánh giá sản phẩm ngay bây giờ.');
        go('order_detail', ['id' => $oid]);
    }

    if ($action === 'order_dispute_create') {
        $u = need_login();
        $oid = positive_int($_POST['order_id'] ?? 0);
        $reason = storefront_post_text('reason');
        $details = storefront_post_text('details');
        if (utf8_len($reason) < 3 || utf8_len($reason) > 255 || utf8_len($details) < 10 || utf8_len($details) > 2000) {
            throw new RuntimeException('Vui lòng chọn lý do và mô tả chi tiết vấn đề (tối thiểu 10 ký tự).');
        }
        $o = dbone('SELECT * FROM orders WHERE id=? AND user_id=?', [$oid, (int)$u['id']]);
        if (!$o || !in_array($o['order_status'], ['shipping', 'completed'], true)) {
            throw new RuntimeException('Chỉ có thể gửi khiếu nại/hoàn tiền với đơn đang giao hoặc đã hoàn tất.');
        }
        if (order_dispute($oid)) {
            throw new RuntimeException('Đơn hàng này đã có yêu cầu khiếu nại đang xử lý.');
        }
        execsql(
            'INSERT INTO order_disputes(order_id, user_id, reason, details) VALUES(?, ?, ?, ?)',
            [$oid, (int)$u['id'], $reason, $details]
        );
        $vendorOwner = dbone('SELECT user_id FROM vendors WHERE id=?', [(int)$o['vendor_id']]);
        if ($vendorOwner) {
            notify_user(
                (int)$vendorOwner['user_id'],
                'Khiếu nại mới cho đơn ' . $o['order_code'],
                'Lý do: ' . $reason,
                url('vendor_orders')
            );
        }
        notify_admins('Khiếu nại đơn hàng ' . $o['order_code'], 'Khách ' . $u['full_name'] . ': ' . $reason, url('admin_orders'));
        flash('Đã gửi yêu cầu khiếu nại / hoàn tiền. Xưởng và Quản trị viên sẽ liên hệ xử lý.');
        go('order_detail', ['id' => $oid]);
    }

    if ($action === 'order_reorder') {
        $u = need_role('client', 'vendor');
        $oid = positive_int($_POST['order_id'] ?? 0);
        $o = dbone('SELECT id FROM orders WHERE id=? AND user_id=?', [$oid, (int)$u['id']]);
        if (!$o) {
            throw new RuntimeException('Không tìm thấy đơn hàng.');
        }
        $items = order_items($oid);
        $added = 0;
        $_SESSION['cart'] ??= [];
        foreach ($items as $item) {
            if (empty($item['product_id'])) {
                continue;
            }
            $p = public_product((int)$item['product_id']);
            if (!$p || (int)$p['stock'] < 1) {
                continue;
            }
            $pid = (int)$p['id'];
            $cur = (int)($_SESSION['cart'][$pid] ?? 0);
            $nextQty = min((int)$p['stock'], $cur + max(1, (int)$item['quantity']));
            if ($nextQty > 0) {
                $_SESSION['cart'][$pid] = $nextQty;
                $added++;
            }
        }
        if ($added === 0) {
            throw new RuntimeException('Không có sản phẩm nào trong đơn cũ còn đang bán hoặc còn tồn kho.');
        }
        flash('Đã thêm ' . $added . ' sản phẩm từ đơn cũ vào giỏ hàng.');
        go('cart');
    }

    /* ===== 7. ĐẶT IN 3D THEO FILE (CUSTOM QUOTES) ===== */
    if ($action === 'quote_create') {
        $u = need_role('client', 'vendor');
        $vendorId = positive_int($_POST['vendor_id'] ?? 0);
        $materialId = positive_int($_POST['material_id'] ?? 0);
        $volume = filter_var($_POST['volume_cm3'] ?? '', FILTER_VALIDATE_FLOAT);
        $infill = filter_var($_POST['infill_percent'] ?? 20, FILTER_VALIDATE_INT);
        $layer = filter_var($_POST['layer_height'] ?? 0.20, FILTER_VALIDATE_FLOAT);
        $qty = positive_int($_POST['quantity'] ?? 1, 100);
        $color = storefront_post_text('color');
        $notes = storefront_post_text('notes');

        if ($volume === false || $volume < 1 || $volume > 50000) {
            throw new RuntimeException('Thể tích mô hình phải từ 1 đến 50.000 cm³.');
        }
        if ($infill === false || $infill < 5 || $infill > 100) {
            throw new RuntimeException('Mật độ đặc (infill) phải từ 5% đến 100%.');
        }
        if ($layer === false || $layer < 0.05 || $layer > 0.60) {
            throw new RuntimeException('Chiều cao lớp in phải từ 0.05mm đến 0.60mm.');
        }
        if (utf8_len($color) > 60 || utf8_len($notes) > 500) {
            throw new RuntimeException('Màu sắc hoặc ghi chú vượt quá độ dài cho phép.');
        }

        $mat = dbone(
            "SELECT m.*, v.user_id AS vendor_user_id, v.shop_name
             FROM materials m
             JOIN vendors v ON v.id = m.vendor_id
             JOIN users u ON u.id = v.user_id
             WHERE m.id = ? AND m.vendor_id = ? AND m.status = 1 AND v.status = 'approved' AND u.status = 1",
            [$materialId, $vendorId]
        );
        if (!$mat) {
            throw new RuntimeException('Xưởng in hoặc vật liệu đã chọn không hợp lệ.');
        }
        $uploaded = upload_3d_model('model_file');
        $estimated = estimate_3d_print_price((float)$mat['price_per_cm3'], (float)$volume, (int)$infill, (float)$layer, $qty);
        try {
            execsql(
                "INSERT INTO custom_quotes(user_id, vendor_id, material_id, color, file_path, original_filename, volume_cm3, infill_percent, layer_height, quantity, notes, estimated_price, status)
                 VALUES(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending_review')",
                [
                    (int)$u['id'], $vendorId, $materialId, $color !== '' ? $color : null,
                    $uploaded['path'], $uploaded['original_name'], round((float)$volume, 2),
                    (int)$infill, round((float)$layer, 2), $qty, $notes !== '' ? $notes : null, $estimated
                ]
            );
        } catch (Throwable $e) {
            $full = __DIR__ . '/../../' . $uploaded['path'];
            if (is_file($full)) {
                @unlink($full);
            }
            throw $e;
        }
        notify_user(
            (int)$mat['vendor_user_id'],
            'Yêu cầu báo giá in 3D mới',
            $u['full_name'] . ' gửi file ' . $uploaded['original_name'] . ' (' . $mat['name'] . ', ước tính ' . money($estimated) . ').',
            url('vendor_quotes')
        );
        flash('Đã gửi yêu cầu báo giá in 3D thành công! Xưởng ' . $mat['shop_name'] . ' sẽ phản hồi sớm.');
        go('custom_quote');
    }

    if ($action === 'vendor_quote_update') {
        $vendor = approved_vendor();
        $qid = positive_int($_POST['quote_id'] ?? 0);
        $decision = storefront_post_text('decision');
        $vendorNote = storefront_post_text('vendor_note');
        if (!in_array($decision, ['approved', 'rejected'], true)) {
            throw new RuntimeException('Trạng thái duyệt báo giá không hợp lệ.');
        }
        if (utf8_len($vendorNote) > 255) {
            throw new RuntimeException('Ghi chú xưởng tối đa 255 ký tự.');
        }
        $q = dbone('SELECT * FROM custom_quotes WHERE id=? AND vendor_id=?', [$qid, (int)$vendor['id']]);
        if (!$q || !in_array($q['status'], ['pending_review', 'approved'], true)) {
            throw new RuntimeException('Không tìm thấy yêu cầu báo giá hợp lệ để cập nhật.');
        }
        $price = $decision === 'approved' ? safe_price($_POST['estimated_price'] ?? $q['estimated_price']) : (int)round((float)$q['estimated_price']);
        execsql(
            'UPDATE custom_quotes SET estimated_price=?, status=?, vendor_note=? WHERE id=? AND vendor_id=?',
            [$price, $decision, $vendorNote !== '' ? $vendorNote : null, $qid, (int)$vendor['id']]
        );
        notify_user(
            (int)$q['user_id'],
            $decision === 'approved' ? 'Báo giá in 3D #' . $qid . ' đã được duyệt' : 'Báo giá in 3D #' . $qid . ' bị từ chối',
            $decision === 'approved'
                ? 'Xưởng ' . $vendor['shop_name'] . ' chốt giá ' . money($price) . '. Bạn có thể đặt đơn ngay.'
                : 'Xưởng ' . $vendor['shop_name'] . ' từ chối' . ($vendorNote !== '' ? ': ' . $vendorNote : '.'),
            url('custom_quote')
        );
        flash($decision === 'approved' ? 'Đã duyệt báo giá và gửi tới khách hàng.' : 'Đã từ chối yêu cầu báo giá.');
        go('vendor_quotes');
    }

    if ($action === 'quote_order') {
        $u = need_role('client', 'vendor');
        $qid = positive_int($_POST['quote_id'] ?? 0);
        $name = storefront_post_text('receiver_name', (string)$u['full_name']);
        $phone = storefront_post_text('receiver_phone', (string)($u['phone'] ?? ''));
        $address = storefront_post_text('address');
        $method = storefront_post_text('payment_option', 'cod');
        if (utf8_len($name) < 2 || utf8_len($name) > 100 || !preg_match('/^[+0-9 .-]{8,20}$/D', $phone)
            || utf8_len($address) < 10 || utf8_len($address) > 255) {
            throw new RuntimeException('Vui lòng nhập đầy đủ tên, số điện thoại và địa chỉ giao hàng.');
        }
        if (!in_array($method, ['cod', 'wallet'], true)) {
            throw new RuntimeException('Phương thức thanh toán không hợp lệ.');
        }
        $uid = (int)$u['id'];
        $pdo->beginTransaction();
        try {
            $q = dbone("SELECT cq.*, v.user_id AS vendor_user_id, v.shop_name FROM custom_quotes cq JOIN vendors v ON v.id=cq.vendor_id WHERE cq.id=? AND cq.user_id=? FOR UPDATE", [$qid, $uid]);
            if (!$q || $q['status'] !== 'approved') {
                throw new RuntimeException('Báo giá chưa được xưởng duyệt hoặc đã đặt đơn.');
            }
            $total = (int)round((float)$q['estimated_price']);
            if ($method === 'wallet') {
                execsql('INSERT IGNORE INTO wallet_accounts(user_id, balance) VALUES(?, 0)', [$uid]);
                $wallet = dbone('SELECT balance FROM wallet_accounts WHERE user_id=? FOR UPDATE', [$uid]);
                $bal = (int)($wallet['balance'] ?? 0);
                if ($bal < $total) {
                    throw new RuntimeException('Số dư ví không đủ (' . money($bal) . '). Cần ' . money($total) . '.');
                }
            }
            $code = generate_order_code();
            execsql(
                "INSERT INTO orders(order_code, user_id, vendor_id, receiver_name, receiver_phone, shipping_address, total_amount, shipping_fee, payment_method, order_status)
                 VALUES(?, ?, ?, ?, ?, ?, ?, 0, ?, 'pending')",
                [$code, $uid, (int)$q['vendor_id'], $name, $phone, $address, $total, $method]
            );
            $orderId = (int)$pdo->lastInsertId();
            $unitPrice = (int)round($total / max(1, (int)$q['quantity']));
            execsql(
                'INSERT INTO order_items(order_id, product_id, custom_quote_id, quantity, unit_price) VALUES(?, NULL, ?, ?, ?)',
                [$orderId, $qid, (int)$q['quantity'], $unitPrice]
            );
            execsql("UPDATE custom_quotes SET status='ordered' WHERE id=?", [$qid]);
            if ($method === 'wallet') {
                $newBal = $bal - $total;
                execsql('UPDATE wallet_accounts SET balance=? WHERE user_id=?', [$newBal, $uid]);
                execsql(
                    "INSERT INTO wallet_transactions(user_id, direction, amount, balance_after, type, reference_type, reference_id, description)
                     VALUES(?, 'debit', ?, ?, 'order_payment', 'orders', ?, ?)",
                    [$uid, $total, $newBal, $orderId, 'Thanh toán đơn in 3D ' . $code]
                );
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        notify_user(
            (int)$q['vendor_user_id'],
            'Đơn in 3D mới ' . $code,
            $u['full_name'] . ' đã xác nhận đặt đơn từ báo giá #' . $qid . ' (' . money($total) . ').',
            url('vendor_orders')
        );
        flash('Đã tạo đơn hàng in 3D ' . $code . ' thành công!');
        go('order_detail', ['id' => $orderId]);
    }

    /* ===== 8. NHẮN TIN TRỰC TIẾP VỚI XƯỞNG IN ===== */
    if ($action === 'shop_message_send') {
        $u = need_login();
        $uid = (int)$u['id'];
        $vendorId = positive_int($_POST['vendor_id'] ?? 0);
        $buyerId = positive_int($_POST['buyer_id'] ?? $uid);
        $productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
        $orderId = filter_var($_POST['order_id'] ?? null, FILTER_VALIDATE_INT);
        $msg = storefront_post_text('message');
        if (utf8_len($msg) < 1 || utf8_len($msg) > 1500) {
            throw new RuntimeException('Nội dung tin nhắn cần từ 1 đến 1500 ký tự.');
        }
        $vendor = dbone("SELECT id, user_id, shop_name FROM vendors WHERE id=? AND status='approved'", [$vendorId]);
        if (!$vendor) {
            throw new RuntimeException('Gian hàng không tồn tại hoặc chưa được duyệt.');
        }
        $isVendorSender = ((int)$vendor['user_id'] === $uid) && ($buyerId !== $uid);
        if (!$isVendorSender) {
            $buyerId = $uid;
            $senderRole = 'buyer';
            if ((int)$vendor['user_id'] === $uid) {
                throw new RuntimeException('Bạn không thể tự nhắn tin cho gian hàng của chính mình.');
            }
        } else {
            $senderRole = 'vendor';
            if (!dbone('SELECT id FROM users WHERE id=? AND status=1', [$buyerId])) {
                throw new RuntimeException('Không tìm thấy tài khoản khách hàng.');
            }
        }
        $pid = ($productId !== false && $productId > 0 && dbone('SELECT id FROM products WHERE id=?', [(int)$productId])) ? (int)$productId : null;
        $oid = ($orderId !== false && $orderId > 0 && dbone('SELECT id FROM orders WHERE id=? AND user_id=? AND vendor_id=?', [(int)$orderId, $buyerId, $vendorId])) ? (int)$orderId : null;

        execsql(
            'INSERT INTO shop_messages(vendor_id, user_id, product_id, order_id, sender_role, message) VALUES(?, ?, ?, ?, ?, ?)',
            [$vendorId, $buyerId, $pid, $oid, $senderRole, $msg]
        );
        $recipientUserId = $senderRole === 'buyer' ? (int)$vendor['user_id'] : $buyerId;
        notify_user(
            $recipientUserId,
            $senderRole === 'buyer' ? 'Tin nhắn mới từ ' . $u['full_name'] : 'Phản hồi từ xưởng ' . $vendor['shop_name'],
            mb_substr($msg, 0, 120, 'UTF-8'),
            url('messages', ['vendor_id' => $vendorId, 'buyer_id' => $buyerId])
        );
        go('messages', ['vendor_id' => $vendorId, 'buyer_id' => $buyerId]);
    }

    throw new RuntimeException('Hành động không tồn tại.');
}
