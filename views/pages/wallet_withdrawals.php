<?php
defined('APP_BOOTSTRAPPED') || exit;
$user = need_role('client', 'vendor');
$wallet = dbone('SELECT balance FROM wallet_accounts WHERE user_id=?', [$user['id']]);
$available = wallet_withdrawable((int)$user['id'], (int)($wallet['balance'] ?? 0));
$pg = max(1, (int)($_GET['p'] ?? 1));
$pager = admin_paginate(
    'SELECT COUNT(*) FROM wallet_withdrawals WHERE user_id=?',
    'SELECT * FROM wallet_withdrawals WHERE user_id=? ORDER BY id DESC',
    [$user['id']],
    $pg,
    10
);
$history = $pager['rows'];
$statuses = ['pending'=>'Chờ xử lý','processing'=>'Đang xử lý','paid'=>'Đã chi trả','rejected'=>'Từ chối'];
?>
<section class="container section page-top">
    <h1 class="page-title">Rút tiền từ ví</h1>
    <div class="panel">
        <p>Số tiền có thể rút <strong><?= h(money($available)) ?></strong></p>
        <p>Phí mỗi yêu cầu <strong><?= h(money(VENDOR_PAYOUT_FEE)) ?></strong></p>
        <?php if ($available > VENDOR_PAYOUT_FEE): ?>
            <form method="post" action="<?= h(url('wallet_withdrawals')) ?>" class="stack">
                <?php csrf_field(); ?>
                <input type="hidden" name="action" value="wallet_withdraw_request">
                <input type="hidden" name="request_key" value="<?= h(bin2hex(random_bytes(16))) ?>">
                <label>Số tiền muốn rút
                    <input id="wallet-withdraw-amount" type="number" name="amount" min="<?= VENDOR_PAYOUT_FEE + 1 ?>" max="<?= h($available) ?>" required>
                </label>
                <p>Thực nhận <strong id="wallet-withdraw-net" aria-live="polite">0 đ</strong></p>
                <label>Ngân hàng <input name="bank_name" maxlength="100" required></label>
                <label>Số tài khoản <input name="bank_account" inputmode="numeric" maxlength="30" required></label>
                <label>Chủ tài khoản <input name="bank_holder" maxlength="120" required></label>
                <button class="btn btn-primary">Gửi yêu cầu rút ví</button>
            </form>
        <?php else: ?>
            <p>Số dư có nguồn nạp SePay đã xác minh cần lớn hơn phí rút.</p>
        <?php endif; ?>
    </div>

    <div class="panel">
        <h2>Lịch sử yêu cầu</h2>
        <?php if (!$history): ?><p>Chưa có yêu cầu rút ví.</p><?php endif; ?>
        <?php foreach ($history as $row): ?>
            <article class="stack">
                <p><strong>#<?= h($row['id']) ?></strong> · <?= h($row['created_at']) ?> · <?= h($statuses[$row['status']]) ?></p>
                <p>Rút <?= h(money($row['amount'])) ?> · Phí <?= h(money($row['fee'])) ?>
                    · Thực nhận <?= h(money($row['transfer_amount'])) ?></p>
                <?php if ($row['bank_reference'] !== null): ?><p>Mã chuyển khoản <?= h($row['bank_reference']) ?></p><?php endif; ?>
                <?php if ($row['rejection_reason'] !== null): ?><p><?= h($row['rejection_reason']) ?></p><?php endif; ?>
            </article>
        <?php endforeach; ?>
        <?= render_pagination('wallet_withdrawals', $pager) ?>
    </div>
</section>
<script>
const walletWithdrawAmount = document.getElementById('wallet-withdraw-amount');
if (walletWithdrawAmount) {
    walletWithdrawAmount.addEventListener('input', () => {
        const net = Math.max(0, Number(walletWithdrawAmount.value) - <?= VENDOR_PAYOUT_FEE ?>);
        document.getElementById('wallet-withdraw-net').textContent = net.toLocaleString('vi-VN') + ' đ';
    });
}
</script>

