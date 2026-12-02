<?php

declare(strict_types=1);
defined('APP_BOOTSTRAPPED') || exit;

function review_action(string $action): void
{
    if ($action !== 'review_add') {
        throw new RuntimeException('Hành động không hợp lệ.');
    }

    global $pdo;
    $u = need_login();
    $pid = positive_int($_POST['product_id'] ?? 0, 2147483647);
    $rating = positive_int($_POST['rating'] ?? '', 5);
    $submitted = $_POST['comment'] ?? null;
    $comment = is_string($submitted) ? trim($submitted) : '';
    $length = preg_match_all('/./us', $comment);

    if (!public_product($pid)) {
        throw new RuntimeException('Sản phẩm không tồn tại.');
    }
    if ($length === false || $length < 5 || $length > 1000) {
        throw new RuntimeException('Nội dung đánh giá cần từ 5 đến 1000 ký tự.');
    }

    $pdo->beginTransaction();
    try {
        dbone('SELECT id FROM users WHERE id = ? FOR UPDATE', [$u['id']]);
        $existing = dbone('SELECT id FROM reviews WHERE product_id = ? AND user_id = ? ORDER BY id DESC LIMIT 1', [$pid, $u['id']]);
        if ($existing) {
            execsql('UPDATE reviews SET rating = ?, comment = ?, created_at = NOW() WHERE id = ?', [$rating, $comment, $existing['id']]);
        } else {
            execsql('INSERT INTO reviews (user_id, product_id, rating, comment) VALUES (?, ?, ?, ?)', [$u['id'], $pid, $rating, $comment]);
        }
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
    flash($existing ? 'Đã cập nhật đánh giá của bạn.' : 'Cảm ơn bạn đã gửi đánh giá!');

    go('product', ['id' => $pid]);
}
