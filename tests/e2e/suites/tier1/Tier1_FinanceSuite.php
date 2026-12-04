<?php
declare(strict_types=1);

return static function (TestRegistry $registry): void {
    // ------------------------------------------------------------------
    // Feature: payouts (Tier 1)
    // ------------------------------------------------------------------

    $registry->register(
        'PAY-T1-01',
        1,
        'payouts',
        'Settle completed COD & wallet orders (admin_payout_settle)',
        ['ORIGINAL_REQUEST', 'PROJECT.md F9'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);
                $buyerId = $db->createUser(['role' => 'client', 'status' => 1]);
                $db->createWalletAccount($buyerId, 50000);
                $vUid = $db->createUser(['role' => 'vendor', 'status' => 1]);
                $vid = $db->createVendor($vUid, ['status' => 'approved']);

                $codCode = strtoupper('E2E' . $db->runId() . 'CODSTL');
                $codOid = $db->createOrder($buyerId, $vid, [
                    'order_code' => $codCode,
                    'payment_method' => 'cod',
                    'order_status' => 'completed',
                    'total_amount' => 200000,
                    'completed_at' => date('Y-m-d H:i:s'),
                ]);

                $walCode = strtoupper('E2E' . $db->runId() . 'WALSTL');
                $walOid = $db->createOrder($buyerId, $vid, [
                    'order_code' => $walCode,
                    'payment_method' => 'wallet',
                    'order_status' => 'completed',
                    'total_amount' => 150000,
                    'completed_at' => date('Y-m-d H:i:s'),
                ]);
                $db->createWalletTransaction($buyerId, 'debit', 150000, 50000, 'order_payment', 'orders', $walOid);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                $refA = $db->uniq('STL_A');
                $page1 = $admin->get('admin.php', ['section' => 'payouts']);
                Assertions::assertHttpStatus(200, $page1);
                $postA = $admin->submitForm($page1['body'], 'admin_payout_settle', ['bank_reference' => $refA], [], false, ['id' => (string)$codOid]);
                Assertions::assertRedirectTo('admin.php?section=payouts', $postA);
                $page2 = $admin->followRedirects($postA);
                Assertions::assertFlashSuccess($page2, 'Đã lưu kết quả đối soát.');

                $refB = $db->uniq('STL_B');
                $postB = $admin->submitForm($page2['body'], 'admin_payout_settle', ['bank_reference' => $refB], [], false, ['id' => (string)$walOid]);
                Assertions::assertRedirectTo('admin.php?section=payouts', $postB);
                $page3 = $admin->followRedirects($postB);
                Assertions::assertFlashSuccess($page3, 'Đã lưu kết quả đối soát.');

                Assertions::assertDbRow($db->pdo(), 'SELECT * FROM vendor_order_settlements WHERE order_id = ? AND bank_reference = ?', [$codOid, $refA]);
                Assertions::assertDbRow($db->pdo(), 'SELECT * FROM vendor_order_settlements WHERE order_id = ? AND bank_reference = ?', [$walOid, $refB]);
                Assertions::assertSame('eligible', $db->scalar('SELECT status FROM vendor_earnings WHERE order_id = ?', [$codOid]));
                Assertions::assertSame('eligible', $db->scalar('SELECT status FROM vendor_earnings WHERE order_id = ?', [$walOid]));
                Assertions::assertNotContains($codCode, $page3['body']);
                Assertions::assertNotContains($walCode, $page3['body']);
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'PAY-T1-02',
        1,
        'payouts',
        'List, search, status filter & pagination across >25 payouts',
        ['ORIGINAL_REQUEST', 'PROJECT.md F9'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $adminId = $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);
                $vUid = $db->createUser(['role' => 'vendor', 'status' => 1]);
                $shopName = $db->uniq('PayPgShop');
                $vid = $db->createVendor($vUid, ['shop_name' => $shopName, 'status' => 'approved']);

                $paidRef = $db->uniq('PAIDREF');
                for ($i = 1; $i <= 28; $i++) {
                    if ($i === 1) {
                        $db->createVendorPayout($vid, 60000, [
                            'status' => 'paid',
                            'handled_by' => $adminId,
                            'bank_reference' => $paidRef,
                            'resolved_at' => date('Y-m-d H:i:s'),
                        ]);
                    } else {
                        $db->createVendorPayout($vid, 50000 + $i * 1000, ['status' => 'pending']);
                    }
                }

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                $p1 = $admin->get('admin.php', ['section' => 'payouts', 'q' => $shopName]);
                Assertions::assertHttpStatus(200, $p1);
                Assertions::assertContains('Trang 1 / 2', $p1['body']);
                Assertions::assertSame(25, substr_count($p1['body'], 'data-admin-row'));

                ['href' => $page2Href, 'param' => $pgParam] = $admin->resolvePaginationPage2($p1['body'], 'PAY-T1-02');
                $p2Link = $admin->get($page2Href);
                Assertions::assertHttpStatus(200, $p2Link);
                Assertions::assertContains('Trang 2 / 2', $p2Link['body']);
                Assertions::assertSame(3, substr_count($p2Link['body'], 'data-admin-row'));

                $p2Direct = $admin->get('admin.php', ['section' => 'payouts', 'q' => $shopName, $pgParam => 2]);
                Assertions::assertHttpStatus(200, $p2Direct);
                Assertions::assertContains('Trang 2 / 2', $p2Direct['body']);

                $filtered = $admin->get('admin.php', ['section' => 'payouts', 'status' => 'paid', 'q' => $paidRef]);
                Assertions::assertHttpStatus(200, $filtered);
                Assertions::assertContains($paidRef, $filtered['body']);
                Assertions::assertContains('1 yêu cầu', $filtered['body']);
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'PAY-T1-03',
        1,
        'payouts',
        'Claim & mark paid workflow updates vendor_earnings & records bank receipt',
        ['ORIGINAL_REQUEST', 'PROJECT.md F9'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $adminId = $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);
                $buyerId = $db->createUser(['role' => 'client', 'status' => 1]);
                $vUid = $db->createUser(['role' => 'vendor', 'status' => 1]);
                $shopName = $db->uniq('PayFlowShop');
                $vid = $db->createVendor($vUid, ['shop_name' => $shopName, 'status' => 'approved']);

                $oid = $db->createOrder($buyerId, $vid, [
                    'payment_method' => 'cod',
                    'order_status' => 'completed',
                    'total_amount' => 100000,
                    'completed_at' => date('Y-m-d H:i:s'),
                ]);
                $db->createVendorOrderSettlement($oid, 100000, $adminId);
                $db->createVendorEarning($oid, $vid, 100000, [
                    'platform_fee' => 5000,
                    'net_amount' => 95000,
                    'status' => 'eligible',
                    'eligible_at' => date('Y-m-d H:i:s'),
                ]);
                $secretAcct = '998877665511';
                $pid = $db->createVendorPayout($vid, 95000, [
                    'bank_account' => $secretAcct,
                    'status' => 'pending',
                ]);
                $db->createVendorPayoutLine($pid, $oid, 95000);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                $list1 = $admin->get('admin.php', ['section' => 'payouts', 'q' => $shopName]);
                Assertions::assertContains('Hiển thị sau khi nhận xử lý', $list1['body']);
                Assertions::assertNotContains($secretAcct, $list1['body']);

                $claimPost = $admin->submitForm($list1['body'], 'admin_payout_claim', [], [], false, ['id' => (string)$pid]);
                Assertions::assertRedirectTo('admin.php?section=payouts', $claimPost);
                $list2 = $admin->get('admin.php', ['section' => 'payouts', 'q' => $shopName]);
                Assertions::assertContains($secretAcct, $list2['body']);

                $pRow = Assertions::assertDbRow($db->pdo(), 'SELECT status, handled_by FROM vendor_payouts WHERE id = ?', [$pid]);
                Assertions::assertSame('processing', (string)$pRow['status']);
                Assertions::assertSame($adminId, (int)$pRow['handled_by']);

                $bankRef = $db->uniq('BANK_PAY');
                $db->trackBankRef($bankRef);
                $paidPost = $admin->submitForm($list2['body'], 'admin_payout_paid', ['bank_reference' => $bankRef], [], false, ['id' => (string)$pid]);
                Assertions::assertRedirectTo('admin.php?section=payouts', $paidPost);
                $afterPaid = $admin->followRedirects($paidPost);
                Assertions::assertFlashSuccess($afterPaid, 'Đã lưu kết quả đối soát.');

                Assertions::assertSame('paid', $db->scalar('SELECT status FROM vendor_payouts WHERE id = ?', [$pid]));
                Assertions::assertDbRow($db->pdo(), "SELECT * FROM withdrawal_bank_receipts WHERE bank_reference = ? AND source_kind = 'vendor' AND source_id = ?", [$bankRef, $pid]);
                $earn = Assertions::assertDbRow($db->pdo(), 'SELECT status, payout_reference FROM vendor_earnings WHERE order_id = ?', [$oid]);
                Assertions::assertSame('paid', (string)$earn['status']);
                Assertions::assertSame($bankRef, (string)$earn['payout_reference']);
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'PAY-T1-04',
        1,
        'payouts',
        'Reject payout frees vendor earnings for re-payout on vendor portal',
        ['ORIGINAL_REQUEST', 'PROJECT.md F9'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'Pass1234!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $adminId = $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);
                $buyerId = $db->createUser(['role' => 'client', 'status' => 1]);
                $vendorEmail = $db->uniq('vpay') . '@e2e.test';
                $vUid = $db->createUser(['email' => $vendorEmail, 'plain_password' => $pass, 'role' => 'vendor', 'status' => 1]);
                $shopName = $db->uniq('RejPayShop');
                $vid = $db->createVendor($vUid, ['shop_name' => $shopName, 'status' => 'approved']);

                $oid = $db->createOrder($buyerId, $vid, [
                    'payment_method' => 'cod',
                    'order_status' => 'completed',
                    'total_amount' => 105263,
                    'completed_at' => date('Y-m-d H:i:s'),
                ]);
                $db->createVendorOrderSettlement($oid, 105263, $adminId);
                $db->createVendorEarning($oid, $vid, 105263, [
                    'platform_fee' => 5263,
                    'net_amount' => 100000,
                    'status' => 'eligible',
                    'eligible_at' => date('Y-m-d H:i:s'),
                ]);
                $pid = $db->createVendorPayout($vid, 100000, ['status' => 'pending']);
                $db->createVendorPayoutLine($pid, $oid, 100000);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                $list = $admin->get('admin.php', ['section' => 'payouts', 'q' => $shopName]);
                $rejPost = $admin->submitForm($list['body'], 'admin_payout_reject', ['reason' => 'Sai so tai khoan'], [], false, ['id' => (string)$pid]);
                Assertions::assertRedirectTo('admin.php?section=payouts', $rejPost);

                $pRow = Assertions::assertDbRow($db->pdo(), 'SELECT status, rejection_reason FROM vendor_payouts WHERE id = ?', [$pid]);
                Assertions::assertSame('rejected', (string)$pRow['status']);
                Assertions::assertSame('Sai so tai khoan', (string)$pRow['rejection_reason']);
                Assertions::assertSame('eligible', $db->scalar('SELECT status FROM vendor_earnings WHERE order_id = ?', [$oid]));

                /** @var CgiClient $vendor */
                $vendor = ($ctx['cgi'])();
                $vendor->loginAndFollow($vendorEmail, $pass);
                $vPage = $vendor->get('index.php', ['page' => 'vendor_payouts']);
                Assertions::assertHttpStatus(200, $vPage);
                Assertions::assertContains('100.000đ', $vPage['body']);
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'PAY-T1-05',
        1,
        'payouts',
        'Settle idempotency & partial payout keeps earnings eligible until fully paid',
        ['ORIGINAL_REQUEST', 'PROJECT.md F9'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $adminId = $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);
                $buyerId = $db->createUser(['role' => 'client', 'status' => 1]);
                $vUid = $db->createUser(['role' => 'vendor', 'status' => 1]);
                $shopName = $db->uniq('PartPayShop');
                $vid = $db->createVendor($vUid, ['shop_name' => $shopName, 'status' => 'approved']);

                $oid = $db->createOrder($buyerId, $vid, [
                    'payment_method' => 'cod',
                    'order_status' => 'completed',
                    'total_amount' => 105263,
                    'completed_at' => date('Y-m-d H:i:s'),
                ]);
                $db->createVendorOrderSettlement($oid, 105263, $adminId, $db->uniq('STL_INIT'));
                $db->createVendorEarning($oid, $vid, 105263, [
                    'platform_fee' => 5263,
                    'net_amount' => 100000,
                    'status' => 'eligible',
                    'eligible_at' => date('Y-m-d H:i:s'),
                ]);
                $pid = $db->createVendorPayout($vid, 60000, [
                    'status' => 'processing',
                    'handled_by' => $adminId,
                ]);
                $db->createVendorPayoutLine($pid, $oid, 60000);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                $list = $admin->get('admin.php', ['section' => 'payouts', 'q' => $shopName]);
                $csrf = $admin->extractCsrf($list['body']);

                // Re-POST settle idempotently
                $reSettle = $admin->postForm('admin.php?section=payouts', [
                    'csrf' => $csrf,
                    'action' => 'admin_payout_settle',
                    'id' => (string)$oid,
                    'bank_reference' => $db->uniq('STL_DUP'),
                ]);
                Assertions::assertRedirectTo('admin.php?section=payouts', $reSettle);
                Assertions::assertSame(1, (int)$db->scalar('SELECT COUNT(*) FROM vendor_order_settlements WHERE order_id = ?', [$oid]));

                // Mark partial 60000 payout as paid
                $payRef = $db->uniq('PARTIAL_REF');
                $db->trackBankRef($payRef);
                $paidPost = $admin->submitForm($list['body'], 'admin_payout_paid', ['bank_reference' => $payRef], [], false, ['id' => (string)$pid]);
                Assertions::assertRedirectTo('admin.php?section=payouts', $paidPost);

                Assertions::assertSame('paid', $db->scalar('SELECT status FROM vendor_payouts WHERE id = ?', [$pid]));
                Assertions::assertSame('eligible', $db->scalar('SELECT status FROM vendor_earnings WHERE order_id = ?', [$oid]), 'Partial payout must keep earnings eligible until SUM(paid)=net_amount');
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'PAY-T1-06',
        1,
        'payouts',
        'Inspect payout_detail view (lines, handler, bank reference, resolved time)',
        ['PROJECT.md F9'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $adminName = $db->uniq('PayoutAdmin');
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $adminId = $db->createUser(['full_name' => $adminName, 'email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);
                $buyerId = $db->createUser(['role' => 'client', 'status' => 1]);
                $vUid = $db->createUser(['role' => 'vendor', 'status' => 1]);
                $shopName = $db->uniq('DetPayShop');
                $vid = $db->createVendor($vUid, ['shop_name' => $shopName, 'status' => 'approved']);

                $oid = $db->createOrder($buyerId, $vid, [
                    'payment_method' => 'cod',
                    'order_status' => 'completed',
                    'total_amount' => 100000,
                    'completed_at' => date('Y-m-d H:i:s'),
                ]);
                $db->createVendorEarning($oid, $vid, 100000, ['net_amount' => 95000, 'status' => 'paid', 'paid_at' => date('Y-m-d H:i:s')]);
                $ref = $db->uniq('PAYDETREF');
                $pid = $db->createVendorPayout($vid, 95000, [
                    'status' => 'paid',
                    'handled_by' => $adminId,
                    'bank_reference' => $ref,
                    'resolved_at' => date('Y-m-d H:i:s'),
                ]);
                $db->createVendorPayoutLine($pid, $oid, 95000);
                $db->createWithdrawalBankReceipt($ref, 'vendor', $pid);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                $res = $admin->get('admin.php', ['section' => 'payout_detail', 'id' => $pid]);
                Assertions::assertHttpStatus(200, $res);
                Assertions::assertContains((string)$pid, $res['body']);
                Assertions::assertContains($shopName, $res['body']);
                Assertions::assertContains($adminName, $res['body']);
                Assertions::assertContains($ref, $res['body']);
                Assertions::assertContains('95.000', $res['body']);
            } finally {
                $db->cleanup();
            }
        }
    );

    // ------------------------------------------------------------------
    // Feature: wallet (Tier 1)
    // ------------------------------------------------------------------

    $registry->register(
        'WAL-T1-01',
        1,
        'wallet',
        'List, search, status filter & pagination across >25 wallet withdrawals',
        ['ORIGINAL_REQUEST', 'PROJECT.md F9'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                $uEmail = $db->uniq('walpg') . '@e2e.test';
                $uId = $db->createUser(['email' => $uEmail, 'full_name' => $db->uniq('WalPgUser'), 'role' => 'client', 'status' => 1]);
                $db->createWalletAccount($uId, 100000);

                for ($i = 1; $i <= 28; $i++) {
                    $db->createWalletWithdrawal($uId, 20000 + $i * 1000, [
                        'status' => $i === 1 ? 'pending' : 'rejected',
                        'rejection_reason' => $i === 1 ? null : 'Old test',
                    ]);
                }

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                $p1 = $admin->get('admin.php', ['section' => 'wallet_withdrawals', 'q' => $uEmail]);
                Assertions::assertHttpStatus(200, $p1);
                Assertions::assertContains('Trang 1 / 2', $p1['body']);
                Assertions::assertSame(25, substr_count($p1['body'], 'data-admin-row'));

                ['href' => $page2Href, 'param' => $pgParam] = $admin->resolvePaginationPage2($p1['body'], 'WAL-T1-01');
                $p2Link = $admin->get($page2Href);
                Assertions::assertHttpStatus(200, $p2Link);
                Assertions::assertContains('Trang 2 / 2', $p2Link['body']);
                Assertions::assertSame(3, substr_count($p2Link['body'], 'data-admin-row'));

                $p2Direct = $admin->get('admin.php', ['section' => 'wallet_withdrawals', 'q' => $uEmail, $pgParam => 2]);
                Assertions::assertHttpStatus(200, $p2Direct);
                Assertions::assertContains('Trang 2 / 2', $p2Direct['body']);

                $filtered = $admin->get('admin.php', [
                    'section' => 'wallet_withdrawals',
                    'status' => 'pending',
                    'q' => $uEmail,
                ]);
                Assertions::assertHttpStatus(200, $filtered);
                Assertions::assertContains('1 yêu cầu', $filtered['body']);
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'WAL-T1-02',
        1,
        'wallet',
        'Claim & mark paid wallet withdrawal records bank receipt without modifying balance',
        ['ORIGINAL_REQUEST', 'PROJECT.md F9'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $adminId = $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);
                $uEmail = $db->uniq('walpay') . '@e2e.test';
                $uId = $db->createUser(['email' => $uEmail, 'role' => 'client', 'status' => 1]);
                $db->createWalletAccount($uId, 50000);
                $secretAcct = '665544332211';
                $wid = $db->createWalletWithdrawal($uId, 100000, [
                    'bank_account' => $secretAcct,
                    'status' => 'pending',
                ]);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                $list1 = $admin->get('admin.php', ['section' => 'wallet_withdrawals', 'q' => $uEmail]);
                Assertions::assertContains('Hiển thị sau khi nhận xử lý', $list1['body']);
                Assertions::assertNotContains($secretAcct, $list1['body']);

                $claimPost = $admin->submitForm($list1['body'], 'admin_wallet_withdraw_claim', [], [], false, ['id' => (string)$wid]);
                Assertions::assertRedirectTo('admin.php?section=wallet_withdrawals', $claimPost);
                $list2 = $admin->get('admin.php', ['section' => 'wallet_withdrawals', 'q' => $uEmail]);
                Assertions::assertContains($secretAcct, $list2['body']);

                $wRow = Assertions::assertDbRow($db->pdo(), 'SELECT status, handled_by FROM wallet_withdrawals WHERE id = ?', [$wid]);
                Assertions::assertSame('processing', (string)$wRow['status']);
                Assertions::assertSame($adminId, (int)$wRow['handled_by']);

                $bankRef = $db->uniq('WAL_PAID');
                $db->trackBankRef($bankRef);
                $paidPost = $admin->submitForm($list2['body'], 'admin_wallet_withdraw_paid', ['bank_reference' => $bankRef], [], false, ['id' => (string)$wid]);
                Assertions::assertRedirectTo('admin.php?section=wallet_withdrawals', $paidPost);
                $afterPaid = $admin->followRedirects($paidPost);
                Assertions::assertFlashSuccess($afterPaid, 'Đã cập nhật yêu cầu rút ví.');

                $wAfter = Assertions::assertDbRow($db->pdo(), 'SELECT status, bank_reference FROM wallet_withdrawals WHERE id = ?', [$wid]);
                Assertions::assertSame('paid', (string)$wAfter['status']);
                Assertions::assertSame($bankRef, (string)$wAfter['bank_reference']);
                Assertions::assertDbRow($db->pdo(), "SELECT * FROM withdrawal_bank_receipts WHERE bank_reference = ? AND source_kind = 'wallet' AND source_id = ?", [$bankRef, $wid]);
                Assertions::assertSame(50000, (int)$db->scalar('SELECT balance FROM wallet_accounts WHERE user_id = ?', [$uId]));
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'WAL-T1-03',
        1,
        'wallet',
        'Reject pending withdrawal atomically returns balance & appends ledger entry',
        ['ORIGINAL_REQUEST', 'PROJECT.md F9'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);
                $uEmail = $db->uniq('walrej') . '@e2e.test';
                $uId = $db->createUser(['email' => $uEmail, 'role' => 'client', 'status' => 1]);
                $db->createWalletAccount($uId, 20000);
                $wid = $db->createWalletWithdrawal($uId, 80000, ['status' => 'pending']);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                $list = $admin->get('admin.php', ['section' => 'wallet_withdrawals', 'q' => $uEmail]);
                $rejPost = $admin->submitForm($list['body'], 'admin_wallet_withdraw_reject', ['reason' => 'Thong tin ngan hang sai'], [], false, ['id' => (string)$wid]);
                Assertions::assertRedirectTo('admin.php?section=wallet_withdrawals', $rejPost);
                $after = $admin->followRedirects($rejPost);
                Assertions::assertFlashSuccess($after, 'Đã cập nhật yêu cầu rút ví.');

                $wRow = Assertions::assertDbRow($db->pdo(), 'SELECT status, rejection_reason FROM wallet_withdrawals WHERE id = ?', [$wid]);
                Assertions::assertSame('rejected', (string)$wRow['status']);
                Assertions::assertSame('Thong tin ngan hang sai', (string)$wRow['rejection_reason']);
                Assertions::assertSame(100000, (int)$db->scalar('SELECT balance FROM wallet_accounts WHERE user_id = ?', [$uId]));

                $tx = Assertions::assertDbRow(
                    $db->pdo(),
                    "SELECT * FROM wallet_transactions WHERE user_id = ? AND type = 'wallet_withdrawal_return' AND reference_type = 'wallet_withdrawals' AND reference_id = ?",
                    [$uId, $wid]
                );
                Assertions::assertSame('credit', (string)$tx['direction']);
                Assertions::assertSame(80000, (int)$tx['amount']);
                Assertions::assertSame(100000, (int)$tx['balance_after']);
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'WAL-T1-04',
        1,
        'wallet',
        'Reject claimed withdrawal returns balance & preserves wallet_withdrawable',
        ['ORIGINAL_REQUEST', 'PROJECT.md F9'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'Pass1234!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $adminId = $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);
                $uEmail = $db->uniq('walsepay') . '@e2e.test';
                $uId = $db->createUser(['email' => $uEmail, 'plain_password' => $pass, 'role' => 'client', 'status' => 1]);

                $topupId = $db->createWalletTopup($uId, 200000, ['status' => 'paid']);
                $db->createWalletAccount($uId, 120000);
                $db->createWalletTransaction($uId, 'credit', 200000, 200000, 'topup', 'wallet_topups', $topupId, 'Nap SePay');
                $wid = $db->createWalletWithdrawal($uId, 80000, [
                    'status' => 'processing',
                    'handled_by' => $adminId,
                ]);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                $list = $admin->get('admin.php', ['section' => 'wallet_withdrawals', 'q' => $uEmail]);
                $rejPost = $admin->submitForm($list['body'], 'admin_wallet_withdraw_reject', ['reason' => 'Huy theo yeu cau'], [], false, ['id' => (string)$wid]);
                Assertions::assertRedirectTo('admin.php?section=wallet_withdrawals', $rejPost);
                Assertions::assertSame(200000, (int)$db->scalar('SELECT balance FROM wallet_accounts WHERE user_id = ?', [$uId]));

                /** @var CgiClient $buyer */
                $buyer = ($ctx['cgi'])();
                $buyer->loginAndFollow($uEmail, $pass);
                $wPage = $buyer->get('index.php', ['page' => 'wallet_withdrawals']);
                Assertions::assertHttpStatus(200, $wPage);
                Assertions::assertContains('Số tiền có thể rút', $wPage['body']);
                Assertions::assertContains('200.000đ', $wPage['body']);
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'WAL-T1-05',
        1,
        'wallet',
        'Client request -> Admin reject end-to-end withdrawal lifecycle',
        ['ORIGINAL_REQUEST', 'PROJECT.md F9'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'Pass1234!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);
                $uEmail = $db->uniq('wal_e2e') . '@e2e.test';
                $uId = $db->createUser(['email' => $uEmail, 'plain_password' => $pass, 'role' => 'client', 'status' => 1]);

                $topupId = $db->createWalletTopup($uId, 200000, ['status' => 'paid']);
                $db->createWalletAccount($uId, 200000);
                $db->createWalletTransaction($uId, 'credit', 200000, 200000, 'topup', 'wallet_topups', $topupId, 'Nap SePay');

                /** @var CgiClient $buyer */
                $buyer = ($ctx['cgi'])();
                $buyer->loginAndFollow($uEmail, $pass);
                $wPage = $buyer->get('index.php', ['page' => 'wallet_withdrawals']);
                Assertions::assertHttpStatus(200, $wPage);

                $reqPost = $buyer->submitForm($wPage['body'], 'wallet_withdraw_request', [
                    'amount' => '100000',
                    'bank_name' => 'ACB',
                    'bank_account' => '1234567890',
                    'bank_holder' => 'NGUYEN CLIENT',
                ]);
                Assertions::assertRedirectTo('index.php?page=wallet_withdrawals', $reqPost);
                Assertions::assertSame(100000, (int)$db->scalar('SELECT balance FROM wallet_accounts WHERE user_id = ?', [$uId]));
                $wRow = Assertions::assertDbRow($db->pdo(), 'SELECT id FROM wallet_withdrawals WHERE user_id = ?', [$uId]);
                $wid = (int)$wRow['id'];
                $db->trackWithdrawal($wid);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);
                $adminList = $admin->get('admin.php', ['section' => 'wallet_withdrawals', 'q' => $uEmail]);
                $rejPost = $admin->submitForm($adminList['body'], 'admin_wallet_withdraw_reject', ['reason' => 'Yeu cau chua hop le'], [], false, ['id' => (string)$wid]);
                Assertions::assertRedirectTo('admin.php?section=wallet_withdrawals', $rejPost);
                Assertions::assertSame(200000, (int)$db->scalar('SELECT balance FROM wallet_accounts WHERE user_id = ?', [$uId]));

                $buyerHistory = $buyer->get('index.php', ['page' => 'wallet_withdrawals']);
                Assertions::assertContains('Từ chối', $buyerHistory['body']);
                Assertions::assertContains('Yeu cau chua hop le', $buyerHistory['body']);
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'WAL-T1-06',
        1,
        'wallet',
        'Inspect wallet_withdraw_detail view',
        ['PROJECT.md F9'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $adminName = $db->uniq('WalAdmin');
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $adminId = $db->createUser(['full_name' => $adminName, 'email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);
                $uEmail = $db->uniq('waldet') . '@e2e.test';
                $uName = $db->uniq('WalDetUser');
                $uId = $db->createUser(['full_name' => $uName, 'email' => $uEmail, 'role' => 'client', 'status' => 1]);
                $db->createWalletAccount($uId, 50000);

                $ref = $db->uniq('WALDETREF');
                $wid = $db->createWalletWithdrawal($uId, 100000, [
                    'status' => 'paid',
                    'handled_by' => $adminId,
                    'bank_reference' => $ref,
                    'resolved_at' => date('Y-m-d H:i:s'),
                ]);
                $db->createWithdrawalBankReceipt($ref, 'wallet', $wid);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                $res = $admin->get('admin.php', ['section' => 'wallet_withdraw_detail', 'id' => $wid]);
                Assertions::assertHttpStatus(200, $res);
                Assertions::assertContains((string)$wid, $res['body']);
                Assertions::assertContains($uName, $res['body']);
                Assertions::assertContains($uEmail, $res['body']);
                Assertions::assertContains('100.000', $res['body']);
                Assertions::assertContains('95.000', $res['body']);
                Assertions::assertContains($adminName, $res['body']);
                Assertions::assertContains($ref, $res['body']);
            } finally {
                $db->cleanup();
            }
        }
    );
};
