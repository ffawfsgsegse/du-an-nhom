<?php
declare(strict_types=1);

need_login();
$currentUser = user();
$userId = (int)$currentUser['id'];

$errorMessage = '';
$topup = null;
$qrUrl = '';
$walletBalance = null;
$bankName = 'ACB';
$accountNo = '3555441';
$accountName = 'PHI VIET DUNG';

try {
    global $pdo;
    if (!isset($pdo) || !$pdo instanceof PDO) {
        throw new RuntimeException('PDO connection unavailable');
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        check_csrf();
        $submittedAmount = $_POST['amount'] ?? '';

        if (!is_string($submittedAmount) || !preg_match('/\A[1-9][0-9]{3,13}\z/', $submittedAmount)) {
            $errorMessage = 'Nhập số tiền nguyên từ 1.000 đ trở lên.';
        } else {
            $newCode = 'NAP' . $userId . 'XA' . strtoupper(bin2hex(random_bytes(6)));
            $orderCode = date('ymdHis') . random_int(100000, 999999);

            $stmt = $pdo->prepare("
                INSERT INTO wallet_topups (user_id, amount, status, payos_order_code, payment_link_id)
                VALUES (?, ?, 'pending', ?, ?)
            ");
            if (!$stmt->execute([$userId, $submittedAmount, $orderCode, $newCode])) {
                throw new RuntimeException('Could not create top-up order');
            }

            $topup = [
                'payment_link_id' => $newCode,
                'amount' => $submittedAmount,
                'status' => 'pending',
            ];
        }
    } elseif (isset($_GET['code'])) {
        $code = is_string($_GET['code']) ? strtoupper(trim($_GET['code'])) : '';

        if (preg_match('/\ANAP[1-9][0-9]{0,9}X(?:A[0-9A-F]{12}|[0-9]{4})\z/', $code)) {
            $stmt = $pdo->prepare("
                SELECT payment_link_id, amount, status FROM wallet_topups
                WHERE user_id = ? AND payment_link_id = ? LIMIT 2
            ");
            if (!$stmt->execute([$userId, $code])) {
                throw new RuntimeException('Could not read top-up order');
            }

            $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if (count($orders) === 1) {
                $topup = $orders[0];
            }
        }

        if ($topup === null) {
            $errorMessage = 'Không tìm thấy lệnh nạp thuộc tài khoản đang đăng nhập.';
        }
    }

    $stmt = $pdo->prepare('SELECT balance FROM wallet_accounts WHERE user_id = ?');
    if (!$stmt->execute([$userId])) {
        throw new RuntimeException('Could not read wallet balance');
    }

    $balance = $stmt->fetchColumn();
    $walletBalance = $balance === false ? 0 : $balance;

    if ($topup !== null && $topup['status'] === 'pending') {
        $qrUrl = vietqr_image(
            $bankName,
            $accountNo,
            (int)$topup['amount'],
            $topup['payment_link_id'],
            $accountName
        );
    }
} catch (Throwable $e) {
    error_log('3DPrintHub top-up [' . $userId . ']: ' . $e->getMessage());
    $errorMessage = 'Chưa thể xử lý lệnh nạp. Vui lòng thử lại.';
}

$status = $topup['status'] ?? '';
$paymentLinkId = $topup['payment_link_id'] ?? '';
$statusUrl = 'index.php?page=topup&code=' . rawurlencode($paymentLinkId);
?>

<section class="container section page-top">
    <div class="topup-wrap">
        <div class="eyebrow">VÍ 3DPRINTHUB · SEPAY</div>
        <h1 class="page-title">Nạp tiền <em>vào ví</em></h1>
        <div class="panel stack">
            <div class="notice notice-info">
                Tài khoản <strong><?= h($currentUser['full_name']) ?></strong> (ID #<?= $userId ?>)
                <?php if ($walletBalance !== null): ?>
                    <br>Số dư ví hiện tại: <strong><?= h(money($walletBalance)) ?></strong>
                <?php endif; ?>
            </div>

            <?php if ($errorMessage !== ''): ?>
                <div class="notice notice-error" role="alert"><?= h($errorMessage) ?></div>
            <?php endif; ?>

            <?php if ($topup !== null): ?>
                <div id="sepay-topup-status" class="topup-qr" data-status="<?= h($status) ?>">
                    <?php if ($status === 'paid'): ?>
                        <div class="notice status-good">✓ Đã cộng tiền vào ví thành công.</div>
                    <?php elseif ($status === 'pending' && $qrUrl !== ''): ?>
                        <img src="<?= h($qrUrl) ?>" alt="Mã QR nạp tiền" class="demo-qr-image">
                        <p>Chuyển đúng số tiền <strong><?= h(money($topup['amount'])) ?></strong></p>
                        <p class="muted">Giữ nguyên nội dung chuyển khoản:</p>
                        <div class="topup-code"><?= h($paymentLinkId) ?></div>
                        <p class="muted">Đang chờ xác nhận tự động từ SePay…</p>
                    <?php elseif ($status !== 'pending'): ?>
                        <div class="notice notice-info">Lệnh nạp này đã đóng.</div>
                    <?php endif; ?>
                </div>
                <div class="topup-actions">
                    <a href="index.php?page=topup" class="btn btn-outline">Tạo lệnh nạp mới</a>
                    <?php if ($status === 'pending'): ?>
                        <a id="sepay-topup-check" href="<?= h($statusUrl) ?>" class="btn btn-primary">Kiểm tra số dư</a>
                    <?php endif; ?>
                </div>
            <?php elseif ($_SERVER['REQUEST_METHOD'] !== 'GET' || !isset($_GET['code'])): ?>
                <form method="POST" action="index.php?page=topup" class="stack">
                    <?php csrf_field(); ?>
                    <label for="amount">Số tiền nạp (VND)
                        <input type="number" id="amount" name="amount" min="1000" max="99999999999999" step="1000" value="50000" required>
                    </label>
                    <div class="topup-presets" role="group" aria-label="Chọn nhanh mệnh giá">
                        <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('amount').value=10000">10.000đ</button>
                        <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('amount').value=50000">50.000đ</button>
                        <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('amount').value=100000">100.000đ</button>
                        <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('amount').value=200000">200.000đ</button>
                    </div>
                    <button type="submit" class="btn btn-primary btn-lg">Tạo mã QR nạp tiền</button>
                </form>
            <?php else: ?>
                <a href="index.php?page=topup" class="btn btn-outline">Quay lại trang nạp tiền</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php if ($status === 'pending'): ?>
<script>
(() => {
    const statusUrl = document.getElementById('sepay-topup-check').href;
    const expires = Date.now() + 120000;

    async function checkTopup() {
        if (Date.now() >= expires) return;

        try {
            const response = await fetch(statusUrl, { cache: 'no-store' });
            if (response.ok) {
                const page = new DOMParser().parseFromString(await response.text(), 'text/html');
                const status = page.getElementById('sepay-topup-status')?.dataset.status;

                if (status && status !== 'pending') {
                    window.location.replace(statusUrl);
                    return;
                }
            }
        } catch (error) {
            // Người dùng vẫn có thể bấm Kiểm tra số dư.
        }

        window.setTimeout(checkTopup, 5000);
    }

    window.setTimeout(checkTopup, 5000);
})();
</script>
<?php endif; ?>