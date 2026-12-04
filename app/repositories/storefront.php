<?php
declare(strict_types=1);
defined('APP_BOOTSTRAPPED') || exit;

/* ===== NOTIFICATIONS ===== */
function notify_user(int $userId, string $title, string $body, ?string $link = null): void
{
    if ($userId < 1) {
        return;
    }
    try {
        execsql(
            'INSERT INTO notifications(user_id, title, body, link) VALUES(?, ?, ?, ?)',
            [$userId, mb_substr(trim($title), 0, 160, 'UTF-8'), mb_substr(trim($body), 0, 255, 'UTF-8'), $link ? substr(trim($link), 0, 255) : null]
        );
    } catch (Throwable $e) {
        error_log('3DPrintHub notify_user: ' . $e->getMessage());
    }
}

function notify_admins(string $title, string $body, ?string $link = null): void
{
    try {
        foreach (dball("SELECT id FROM users WHERE role='admin' AND status=1") as $row) {
            notify_user((int)$row['id'], $title, $body, $link);
        }
    } catch (Throwable $e) {
        error_log('3DPrintHub notify_admins: ' . $e->getMessage());
    }
}

function unread_notification_count(int $userId): int
{
    if ($userId < 1) {
        return 0;
    }
    try {
        return (int)(dbone('SELECT COUNT(*) AS c FROM notifications WHERE user_id=? AND is_read=0', [$userId])['c'] ?? 0);
    } catch (Throwable $e) {
        return 0;
    }
}

function user_notifications_paginated(int $userId, int $page = 1, int $perPage = 12): array
{
    return admin_paginate(
        'SELECT COUNT(*) FROM notifications WHERE user_id=?',
        'SELECT * FROM notifications WHERE user_id=? ORDER BY is_read ASC, id DESC',
        [$userId],
        $page,
        $perPage
    );
}

/* ===== PRODUCT GALLERY, REVIEWS & RELATED ===== */
function product_gallery_images(int $productId): array
{
    if ($productId < 1) {
        return [];
    }
    return dball('SELECT * FROM product_gallery_images WHERE product_id=? ORDER BY sort_order ASC, id ASC', [$productId]);
}

function product_reviews(int $productId): array
{
    if ($productId < 1) {
        return [];
    }
    return dball(
        'SELECT r.*, u.full_name
         FROM reviews r
         JOIN users u ON u.id = r.user_id
         WHERE r.product_id = ?
         ORDER BY r.id DESC',
        [$productId]
    );
}

function product_rating_summary(int $productId): array
{
    $row = dbone('SELECT COUNT(*) AS count, COALESCE(AVG(rating), 0) AS avg_rating FROM reviews WHERE product_id=?', [$productId]);
    return [
        'count' => (int)($row['count'] ?? 0),
        'avg' => round((float)($row['avg_rating'] ?? 0), 1),
    ];
}

function user_can_review_product(int $userId, int $productId): bool
{
    if ($userId < 1 || $productId < 1) {
        return false;
    }
    return dbone(
        "SELECT o.id FROM orders o
         JOIN order_items oi ON oi.order_id = o.id
         WHERE o.user_id = ? AND oi.product_id = ? AND o.order_status = 'completed'
         LIMIT 1",
        [$userId, $productId]
    ) !== null;
}

function user_product_review(int $userId, int $productId): ?array
{
    if ($userId < 1 || $productId < 1) {
        return null;
    }
    return dbone('SELECT * FROM reviews WHERE user_id=? AND product_id=? LIMIT 1', [$userId, $productId]);
}

function related_products(int $productId, int $categoryId, int $limit = 4): array
{
    $limit = max(1, min(12, $limit));
    return dball(
        'SELECT p.*, c.name AS category_name, v.shop_name, m.name AS material_name, pi.image_path,
                (SELECT ROUND(AVG(r.rating), 1) FROM reviews r WHERE r.product_id = p.id) AS avg_rating,
                (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.id) AS review_count
         FROM products p
         JOIN categories c ON c.id = p.category_id
         JOIN vendors v ON v.id = p.vendor_id
         JOIN users u ON u.id = v.user_id
         JOIN materials m ON m.id = p.material_id
         LEFT JOIN product_images pi ON pi.product_id = p.id
         WHERE p.status="active" AND p.deleted_at IS NULL AND v.status="approved" AND u.status=1 AND c.status=1
           AND p.id <> ? AND p.category_id = ?
         ORDER BY p.id DESC
         LIMIT ' . $limit,
        [$productId, $categoryId]
    );
}

/* ===== PUBLIC SHOP PROFILE & CATALOG FILTERS ===== */
function public_shop(int $vendorId): ?array
{
    if ($vendorId < 1) {
        return null;
    }
    return dbone(
        "SELECT v.*, u.full_name AS owner_name, u.created_at AS member_since
         FROM vendors v
         JOIN users u ON u.id = v.user_id
         WHERE v.id = ? AND v.status = 'approved' AND u.status = 1",
        [$vendorId]
    );
}

function public_shop_materials(int $vendorId): array
{
    return dball('SELECT * FROM materials WHERE vendor_id=? AND status=1 ORDER BY name ASC', [$vendorId]);
}

function public_shop_stats(int $vendorId): array
{
    $prod = dbone("SELECT COUNT(*) AS c FROM products WHERE vendor_id=? AND status='active' AND deleted_at IS NULL", [$vendorId]);
    $ord = dbone("SELECT COUNT(*) AS c FROM orders WHERE vendor_id=? AND order_status='completed'", [$vendorId]);
    $rev = dbone(
        'SELECT COUNT(*) AS c, COALESCE(AVG(r.rating), 0) AS avg_r
         FROM reviews r JOIN products p ON p.id = r.product_id
         WHERE p.vendor_id = ?',
        [$vendorId]
    );
    return [
        'products' => (int)($prod['c'] ?? 0),
        'completed_orders' => (int)($ord['c'] ?? 0),
        'reviews' => (int)($rev['c'] ?? 0),
        'avg_rating' => round((float)($rev['avg_r'] ?? 0), 1),
    ];
}

function public_materials_distinct(): array
{
    return dball(
        "SELECT DISTINCT m.name
         FROM materials m
         JOIN vendors v ON v.id = m.vendor_id
         JOIN users u ON u.id = v.user_id
         WHERE m.status = 1 AND v.status = 'approved' AND u.status = 1
         ORDER BY m.name ASC"
    );
}

function public_approved_shops(): array
{
    return dball(
        "SELECT v.id, v.shop_name, v.address, v.printer_capacity
         FROM vendors v
         JOIN users u ON u.id = v.user_id
         WHERE v.status = 'approved' AND u.status = 1
         ORDER BY v.shop_name ASC"
    );
}

/* ===== USER ADDRESSES ===== */
function user_addresses(int $userId): array
{
    return dball('SELECT * FROM user_addresses WHERE user_id=? ORDER BY is_default DESC, id DESC', [$userId]);
}

function user_default_address(int $userId): ?array
{
    return dbone('SELECT * FROM user_addresses WHERE user_id=? ORDER BY is_default DESC, id DESC LIMIT 1', [$userId]);
}

/* ===== WALLET TRANSACTIONS ===== */
function wallet_tx_type_label(string $type): string
{
    return [
        'topup' => 'Nạp ví SePay',
        'order_payment' => 'Thanh toán đơn hàng',
        'order_refund' => 'Hoàn tiền hủy đơn',
        'demo_credit' => 'Cộng tiền demo',
        'wallet_withdrawal' => 'Rút tiền về ngân hàng',
        'wallet_withdrawal_return' => 'Hoàn tiền rút ví bị từ chối',
    ][$type] ?? $type;
}

function user_wallet_transactions_paginated(int $userId, int $page = 1, int $perPage = 12, string $type = ''): array
{
    $where = 'user_id = ?';
    $params = [$userId];
    $allowed = ['topup', 'order_payment', 'order_refund', 'demo_credit', 'wallet_withdrawal', 'wallet_withdrawal_return'];
    if ($type !== '' && in_array($type, $allowed, true)) {
        $where .= ' AND type = ?';
        $params[] = $type;
    }
    return admin_paginate(
        "SELECT COUNT(*) FROM wallet_transactions WHERE $where",
        "SELECT * FROM wallet_transactions WHERE $where ORDER BY id DESC",
        $params,
        $page,
        $perPage
    );
}

/* ===== WISHLISTS ===== */
function is_wishlisted(int $userId, int $productId): bool
{
    if ($userId < 1 || $productId < 1) {
        return false;
    }
    return dbone('SELECT 1 FROM wishlists WHERE user_id=? AND product_id=? LIMIT 1', [$userId, $productId]) !== null;
}

function user_wishlist_count(int $userId): int
{
    if ($userId < 1) {
        return 0;
    }
    try {
        return (int)(dbone(
            "SELECT COUNT(*) AS c
             FROM wishlists w
             JOIN products p ON p.id = w.product_id
             JOIN vendors v ON v.id = p.vendor_id
             JOIN users u ON u.id = v.user_id
             WHERE w.user_id = ? AND p.status='active' AND p.deleted_at IS NULL AND v.status='approved' AND u.status=1",
            [$userId]
        )['c'] ?? 0);
    } catch (Throwable $e) {
        return 0;
    }
}

function user_wishlists_paginated(int $userId, int $page = 1, int $perPage = 12): array
{
    $from = "FROM wishlists w
             JOIN products p ON p.id = w.product_id
             JOIN categories c ON c.id = p.category_id
             JOIN vendors v ON v.id = p.vendor_id
             JOIN users u ON u.id = v.user_id
             JOIN materials m ON m.id = p.material_id";
    $where = "w.user_id = ? AND p.status='active' AND p.deleted_at IS NULL AND v.status='approved' AND u.status=1 AND c.status=1";
    return admin_paginate(
        "SELECT COUNT(*) $from WHERE $where",
        "SELECT p.*, c.name AS category_name, v.shop_name, m.name AS material_name, pi.image_path, w.created_at AS wishlisted_at,
                (SELECT ROUND(AVG(r.rating), 1) FROM reviews r WHERE r.product_id = p.id) AS avg_rating,
                (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.id) AS review_count
         $from LEFT JOIN product_images pi ON pi.product_id = p.id
         WHERE $where ORDER BY w.created_at DESC",
        [$userId],
        $page,
        $perPage
    );
}

/* ===== ORDER DETAIL & DISPUTES ===== */
function customer_order_detail(int $orderId, int $userId): ?array
{
    if ($orderId < 1 || $userId < 1) {
        return null;
    }
    return dbone(
        'SELECT o.*, v.shop_name, v.address AS shop_address, v.user_id AS vendor_user_id
         FROM orders o
         JOIN vendors v ON v.id = o.vendor_id
         WHERE o.id = ? AND o.user_id = ?',
        [$orderId, $userId]
    );
}

function order_dispute(int $orderId): ?array
{
    if ($orderId < 1) {
        return null;
    }
    return dbone('SELECT * FROM order_disputes WHERE order_id=? LIMIT 1', [$orderId]);
}

function dispute_status_label(string $s): string
{
    return ['open' => 'Đang xử lý', 'resolved' => 'Đã giải quyết', 'rejected' => 'Từ chối'][$s] ?? $s;
}

/* ===== CUSTOM 3D QUOTES ===== */
function quote_status_label(string $s): string
{
    return [
        'pending_review' => 'Chờ xưởng báo giá',
        'approved' => 'Đã báo giá · Sẵn sàng đặt',
        'rejected' => 'Xưởng từ chối',
        'ordered' => 'Đã tạo đơn hàng',
    ][$s] ?? $s;
}

function estimate_3d_print_price(float $pricePerCm3, float $volumeCm3, int $infillPercent, float $layerHeight, int $quantity): int
{
    $infillFactor = 0.55 + ($infillPercent / 100.0) * 0.65;
    $layerFactor = $layerHeight <= 0.12 ? 1.25 : ($layerHeight <= 0.16 ? 1.12 : ($layerHeight <= 0.20 ? 1.0 : 0.92));
    $unit = max(15000, (int)round(($volumeCm3 * $pricePerCm3 * $infillFactor * $layerFactor) / 1000) * 1000);
    return $unit * max(1, $quantity);
}

function upload_3d_model(string $name = 'model_file'): array
{
    if (empty($_FILES[$name]) || ($_FILES[$name]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        throw new RuntimeException('Hãy tải lên tệp mô hình 3D (.STL, .OBJ hoặc .3MF).');
    }
    $f = $_FILES[$name];
    if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] < 1 || $f['size'] > 20 * 1024 * 1024) {
        throw new RuntimeException('Tệp 3D phải hợp lệ và nhỏ hơn 20MB.');
    }
    $origName = basename((string)($f['name'] ?? 'model.stl'));
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    if (!in_array($ext, ['stl', 'obj', '3mf'], true)) {
        throw new RuntimeException('Chỉ hỗ trợ định dạng tệp 3D .STL, .OBJ hoặc .3MF.');
    }
    // Chặn PHP/HTML tag giả mạo trong phần đầu tệp văn bản
    $head = (string)@file_get_contents($f['tmp_name'], false, null, 0, 512);
    if (stripos($head, '<?php') !== false || stripos($head, '<script') !== false) {
        throw new RuntimeException('Nội dung tệp 3D không hợp lệ.');
    }
    $dir = __DIR__ . '/../../uploads/models';
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException('Không tạo được thư mục lưu tệp 3D.');
    }
    $relPath = 'uploads/models/' . bin2hex(random_bytes(16)) . '.' . $ext;
    $dest = __DIR__ . '/../../' . $relPath;
    if (!move_uploaded_file($f['tmp_name'], $dest)) {
        throw new RuntimeException('Không lưu được tệp 3D. Kiểm tra quyền ghi uploads/models.');
    }
    return [
        'path' => $relPath,
        'original_name' => mb_substr($origName, 0, 180, 'UTF-8'),
    ];
}

function user_custom_quotes(int $userId): array
{
    return dball(
        'SELECT cq.*, v.shop_name, v.address AS shop_address, m.name AS material_name, m.price_per_cm3
         FROM custom_quotes cq
         JOIN vendors v ON v.id = cq.vendor_id
         JOIN materials m ON m.id = cq.material_id
         WHERE cq.user_id = ?
         ORDER BY cq.id DESC',
        [$userId]
    );
}

function vendor_custom_quotes(int $vendorId): array
{
    return dball(
        'SELECT cq.*, u.full_name AS customer_name, u.email AS customer_email, u.phone AS customer_phone,
                m.name AS material_name, m.price_per_cm3
         FROM custom_quotes cq
         JOIN users u ON u.id = cq.user_id
         JOIN materials m ON m.id = cq.material_id
         WHERE cq.vendor_id = ?
         ORDER BY FIELD(cq.status, "pending_review", "approved", "ordered", "rejected"), cq.id DESC',
        [$vendorId]
    );
}

/* ===== DIRECT BUYER <-> VENDOR MESSAGES ===== */
function shop_message_threads(int $userId, ?int $myVendorId = null): array
{
    $sql = "SELECT t.vendor_id, t.user_id, t.last_id, m.message AS last_message, m.created_at AS last_at, m.sender_role AS last_sender,
                   v.shop_name, u.full_name AS buyer_name,
                   (SELECT COUNT(*) FROM shop_messages sm2
                    WHERE sm2.vendor_id = t.vendor_id AND sm2.user_id = t.user_id AND sm2.is_read = 0
                      AND ((t.user_id = ? AND sm2.sender_role = 'vendor') OR (? > 0 AND t.vendor_id = ? AND sm2.sender_role = 'buyer'))
                   ) AS unread_count
            FROM (
              SELECT vendor_id, user_id, MAX(id) AS last_id
              FROM shop_messages
              WHERE user_id = ? " . ($myVendorId ? 'OR vendor_id = ?' : '') . "
              GROUP BY vendor_id, user_id
            ) t
            JOIN shop_messages m ON m.id = t.last_id
            JOIN vendors v ON v.id = t.vendor_id
            JOIN users u ON u.id = t.user_id
            ORDER BY t.last_id DESC";
    $args = [$userId, (int)$myVendorId, (int)$myVendorId, $userId];
    if ($myVendorId) {
        $args[] = $myVendorId;
    }
    return dball($sql, $args);
}

function shop_thread_messages(int $vendorId, int $buyerId): array
{
    return dball(
        'SELECT sm.*, p.name AS product_name, o.order_code
         FROM shop_messages sm
         LEFT JOIN products p ON p.id = sm.product_id
         LEFT JOIN orders o ON o.id = sm.order_id
         WHERE sm.vendor_id = ? AND sm.user_id = ?
         ORDER BY sm.id ASC
         LIMIT 200',
        [$vendorId, $buyerId]
    );
}

function unread_message_count(int $userId, ?int $myVendorId = null): int
{
    if ($userId < 1) {
        return 0;
    }
    try {
        $buyerUnread = (int)(dbone(
            "SELECT COUNT(*) AS c FROM shop_messages WHERE user_id = ? AND sender_role = 'vendor' AND is_read = 0",
            [$userId]
        )['c'] ?? 0);
        $vendorUnread = 0;
        if ($myVendorId && $myVendorId > 0) {
            $vendorUnread = (int)(dbone(
                "SELECT COUNT(*) AS c FROM shop_messages WHERE vendor_id = ? AND sender_role = 'buyer' AND is_read = 0",
                [$myVendorId]
            )['c'] ?? 0);
        }
        return $buyerUnread + $vendorUnread;
    } catch (Throwable $e) {
        return 0;
    }
}
