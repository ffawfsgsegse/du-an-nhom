<?php
declare(strict_types=1);

return static function (TestRegistry $registry): void {
    // ------------------------------------------------------------------
    // Feature: payouts (Tier 2)
    // ------------------------------------------------------------------

    $registry->register(
        'PAY-T2-01',
        2,
        'payouts',
        'Cross-admin claim lock & bank account privacy masking',
        ['ORIGINAL_REQUEST', 'PROJECT.md F9'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $emailA = $db->uniq('admA') . '@e2e.test';
                $emailB = $db->uniq('admB') . '@e2e.test';
                $idA = $db->createUser(['email' => $emailA, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);
                $db->createUser(['email' => $emailB, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                $vUid = $db->createUser(['role' => 'vendor', 'status' => 1]);
                $shopName = $db->uniq('MaskShop');
                $vid = $db->createVendor($vUid, ['shop_name' => $shopName, 'status' => 'approved']);
                $secretAcct = '8899776655';
                $pid = $db->createVendorPayout($vid, 80000, [
                    'bank_account' => $secretAcct,
                    'status' => 'pending',
                ]);

                /** @var CgiClient $adminA */
                $adminA = ($ctx['cgi'])();
                $adminA->loginAndFollow($emailA, $pass);

                /** @var CgiClient $adminB */
                $adminB = ($ctx['cgi'])();
                $adminB->loginAndFollow($emailB, $pass);

                $listA1 = $adminA->get('admin.php', ['section' => 'payouts', 'q' => $shopName]);
                Assertions::assertNotContains($secretAcct, $listA1['body']);
                Assertions::assertContains('Hiển thị sau khi nhận xử lý', $listA1['body']);

                $claimA = $adminA->submitForm($listA1['body'], 'admin_payout_claim', [], [], false, ['id' => (string)$pid]);
                Assertions::assertRedirectTo('admin.php?section=payouts', $claimA);

                $listB = $adminB->get('admin.php', ['section' => 'payouts', 'q' => $shopName]);
                Assertions::assertNotContains($secretAcct, $listB['body']);
                Assertions::assertContains('Đang do admin khác xử lý', $listB['body']);

                $csrfB = $adminB->extractCsrf($listB['body']);
                $paidB = $adminB->postForm('admin.php?section=payouts', [
                    'csrf' => $csrfB,
                    'action' => 'admin_payout_paid',
                    'id' => (string)$pid,
                    'bank_reference' => $db->uniq('HIJACK'),
                ]);
                Assertions::assertHttpStatus(200, $paidB);
                Assertions::assertErrorBanner($paidB, 'Trạng thái yêu cầu đã đổi hoặc cần bổ sung mã chuyển khoản.');

                $rejB = $adminB->postForm('admin.php?section=payouts', [
                    'csrf' => $csrfB,
                    'action' => 'admin_payout_reject',
                    'id' => (string)$pid,
                    'reason' => 'Hijack reject',
                ]);
                Assertions::assertHttpStatus(200, $rejB);
                Assertions::assertErrorBanner($rejB, 'Trạng thái yêu cầu đã đổi hoặc cần bổ sung mã chuyển khoản.');

                $pRow = Assertions::assertDbRow($db->pdo(), 'SELECT status, handled_by FROM vendor_payouts WHERE id = ?', [$pid]);
                Assertions::assertSame('processing', (string)$pRow['status']);
                Assertions::assertSame($idA, (int)$pRow['handled_by']);
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'PAY-T2-02',
        2,
        'payouts',
        'Duplicate bank_reference rejected across vendor & wallet receipts',
        ['ORIGINAL_REQUEST', 'PROJECT.md F9'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $adminId = $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                $wUid = $db->createUser(['role' => 'client', 'status' => 1]);
                $db->createWalletAccount($wUid, 10000);
                $dupRef = $db->uniq('REF_DUP');
                $wid = $db->createWalletWithdrawal($wUid, 50000, [
                    'status' => 'paid',
                    'handled_by' => $adminId,
                    'bank_reference' => $dupRef,
                ]);
                $db->createWithdrawalBankReceipt($dupRef, 'wallet', $wid);

                $vUid = $db->createUser(['role' => 'vendor', 'status' => 1]);
                $shopName = $db->uniq('DupRefShop');
                $vid = $db->createVendor($vUid, ['shop_name' => $shopName, 'status' => 'approved']);
                $pid = $db->createVendorPayout($vid, 60000, [
                    'status' => 'processing',
                    'handled_by' => $adminId,
                ]);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                $list = $admin->get('admin.php', ['section' => 'payouts', 'q' => $shopName]);
                $res = $admin->submitForm($list['body'], 'admin_payout_paid', ['bank_reference' => $dupRef], [], false, ['id' => (string)$pid]);
                Assertions::assertHttpStatus(200, $res);
                Assertions::assertErrorBanner($res, 'Dữ liệu đã tồn tại hoặc bị ràng buộc.');
                Assertions::assertSame('processing', $db->scalar('SELECT status FROM vendor_payouts WHERE id = ?', [$pid]));
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'PAY-T2-03',
        2,
        'payouts',
        'Settle guard rejects uncompleted, banking, unpaid wallet orders & empty ref',
        ['ORIGINAL_REQUEST', 'PROJECT.md F9'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);
                $buyerId = $db->createUser(['role' => 'client', 'status' => 1]);
                $vUid = $db->createUser(['role' => 'vendor', 'status' => 1]);
                $vid = $db->createVendor($vUid, ['status' => 'approved']);

                $oPrinting = $db->createOrder($buyerId, $vid, ['payment_method' => 'cod', 'order_status' => 'printing']);
                $oBanking = $db->createOrder($buyerId, $vid, ['payment_method' => 'banking', 'order_status' => 'completed']);
                $oWalNoTx = $db->createOrder($buyerId, $vid, ['payment_method' => 'wallet', 'order_status' => 'completed', 'total_amount' => 100000]);
                $oCodValid = $db->createOrder($buyerId, $vid, ['payment_method' => 'cod', 'order_status' => 'completed', 'total_amount' => 100000]);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);
                $page = $admin->get('admin.php', ['section' => 'payouts']);
                $csrf = $admin->extractCsrf($page['body']);

                $cases = [
                    [$oPrinting, $db->uniq('STL_1')],
                    [$oBanking, $db->uniq('STL_2')],
                    [$oWalNoTx, $db->uniq('STL_3')],
                    [$oCodValid, ''],
                ];
                foreach ($cases as [$oid, $ref]) {
                    $res = $admin->postForm('admin.php?section=payouts', [
                        'csrf' => $csrf,
                        'action' => 'admin_payout_settle',
                        'id' => (string)$oid,
                        'bank_reference' => $ref,
                    ]);
                    Assertions::assertHttpStatus(200, $res);
                    Assertions::assertErrorBanner($res);
                    Assertions::assertDbMissing($db->pdo(), 'SELECT order_id FROM vendor_order_settlements WHERE order_id = ?', [$oid]);
                }
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'PAY-T2-04',
        2,
        'payouts',
        'Payout reject & paid validation bounds and terminal-state lock',
        ['ORIGINAL_REQUEST', 'PROJECT.md F9'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $adminId = $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);
                $vUid = $db->createUser(['role' => 'vendor', 'status' => 1]);
                $vid = $db->createVendor($vUid, ['status' => 'approved']);

                $procId = $db->createVendorPayout($vid, 60000, ['status' => 'processing', 'handled_by' => $adminId]);
                $paidId = $db->createVendorPayout($vid, 70000, [
                    'status' => 'paid',
                    'handled_by' => $adminId,
                    'bank_reference' => $db->uniq('PAID_TERM'),
                ]);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);
                $page = $admin->get('admin.php', ['section' => 'payouts']);
                $csrf = $admin->extractCsrf($page['body']);

                foreach (['', str_repeat('x', 256)] as $badReason) {
                    $res = $admin->postForm('admin.php?section=payouts', [
                        'csrf' => $csrf,
                        'action' => 'admin_payout_reject',
                        'id' => (string)$procId,
                        'reason' => $badReason,
                    ]);
                    Assertions::assertHttpStatus(200, $res);
                    Assertions::assertErrorBanner($res);
                }

                foreach (['', str_repeat('R', 121)] as $badRef) {
                    $res = $admin->postForm('admin.php?section=payouts', [
                        'csrf' => $csrf,
                        'action' => 'admin_payout_paid',
                        'id' => (string)$procId,
                        'bank_reference' => $badRef,
                    ]);
                    Assertions::assertHttpStatus(200, $res);
                    Assertions::assertErrorBanner($res);
                }

                $reClaim = $admin->postForm('admin.php?section=payouts', [
                    'csrf' => $csrf,
                    'action' => 'admin_payout_claim',
                    'id' => (string)$paidId,
                ]);
                Assertions::assertHttpStatus(200, $reClaim);
                Assertions::assertErrorBanner($reClaim);

                Assertions::assertSame('processing', $db->scalar('SELECT status FROM vendor_payouts WHERE id = ?', [$procId]));
                Assertions::assertSame('paid', $db->scalar('SELECT status FROM vendor_payouts WHERE id = ?', [$paidId]));
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'PAY-T2-05',
        2,
        'payouts',
        'payout_detail missing ID returns 404 & no delete action allowed',
        ['ORIGINAL_REQUEST', 'PROJECT.md F9'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);
                $vUid = $db->createUser(['role' => 'vendor', 'status' => 1]);
                $vid = $db->createVendor($vUid, ['status' => 'approved']);
                $pid = $db->createVendorPayout($vid, 60000, ['status' => 'pending']);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                $validDetail = $admin->get('admin.php', ['section' => 'payout_detail', 'id' => $pid]);
                Assertions::assertHttpStatus(200, $validDetail, 'Expected 200 on valid seeded payout_detail');
                Assertions::assertHttpStatus(404, $admin->get('admin.php', ['section' => 'payout_detail', 'id' => 999999999]));

                $list = $admin->get('admin.php', ['section' => 'payouts']);
                $csrf = $admin->extractCsrf($list['body']);
                $delRes = $admin->postForm('admin.php?section=payouts', [
                    'csrf' => $csrf,
                    'action' => 'admin_payout_delete',
                    'id' => (string)$pid,
                ]);
                Assertions::assertHttpStatus(200, $delRes);
                Assertions::assertErrorBanner($delRes);
                Assertions::assertDbRow($db->pdo(), 'SELECT id FROM vendor_payouts WHERE id = ?', [$pid]);
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'PAY-T2-06',
        2,
        'payouts',
        'RBAC & CSRF guard on payout admin actions',
        ['ORIGINAL_REQUEST', 'PROJECT.md F9'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'Pass1234!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);
                $vEmail = $db->uniq('pv') . '@e2e.test';
                $vUid = $db->createUser(['email' => $vEmail, 'plain_password' => $pass, 'role' => 'vendor', 'status' => 1]);
                $vid = $db->createVendor($vUid, ['status' => 'approved']);
                $pid = $db->createVendorPayout($vid, 60000, ['status' => 'pending']);

                /** @var CgiClient $vendor */
                $vendor = ($ctx['cgi'])();
                $vHome = $vendor->loginAndFollow($vEmail, $pass);
                $vCsrf = $vendor->extractCsrf($vHome['body']);
                $r1 = $vendor->postForm('admin.php?section=payouts', [
                    'csrf' => $vCsrf,
                    'action' => 'admin_payout_claim',
                    'id' => (string)$pid,
                ]);
                Assertions::assertHttpStatus(403, $r1);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);
                $r2 = $admin->postForm('admin.php?section=payouts', [
                    'csrf' => 'invalid_csrf',
                    'action' => 'admin_payout_claim',
                    'id' => (string)$pid,
                ]);
                Assertions::assertHttpStatus(200, $r2);
                Assertions::assertErrorBanner($r2, 'Phiên xác thực không hợp lệ. Hãy tải lại trang.');
                Assertions::assertSame('pending', $db->scalar('SELECT status FROM vendor_payouts WHERE id = ?', [$pid]));
            } finally {
                $db->cleanup();
            }
        }
    );

    // ------------------------------------------------------------------
    // Feature: wallet (Tier 2)
    // ------------------------------------------------------------------

    $registry->register(
        'WAL-T2-01',
        2,
        'wallet',
        'Cross-admin claim lock & bank account privacy masking on wallet withdrawals',
        ['ORIGINAL_REQUEST', 'PROJECT.md F9'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $emailA = $db->uniq('wadmA') . '@e2e.test';
                $emailB = $db->uniq('wadmB') . '@e2e.test';
                $idA = $db->createUser(['email' => $emailA, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);
                $db->createUser(['email' => $emailB, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                $uEmail = $db->uniq('wmask') . '@e2e.test';
                $uId = $db->createUser(['email' => $uEmail, 'role' => 'client', 'status' => 1]);
                $db->createWalletAccount($uId, 50000);
                $secretAcct = '7766554433';
                $wid = $db->createWalletWithdrawal($uId, 60000, [
                    'bank_account' => $secretAcct,
                    'status' => 'pending',
                ]);

                /** @var CgiClient $adminA */
                $adminA = ($ctx['cgi'])();
                $adminA->loginAndFollow($emailA, $pass);

                /** @var CgiClient $adminB */
                $adminB = ($ctx['cgi'])();
                $adminB->loginAndFollow($emailB, $pass);

                $listA = $adminA->get('admin.php', ['section' => 'wallet_withdrawals', 'q' => $uEmail]);
                Assertions::assertNotContains($secretAcct, $listA['body']);
                $adminA->submitForm($listA['body'], 'admin_wallet_withdraw_claim', [], [], false, ['id' => (string)$wid]);

                $listB = $adminB->get('admin.php', ['section' => 'wallet_withdrawals', 'q' => $uEmail]);
                Assertions::assertNotContains($secretAcct, $listB['body']);
                Assertions::assertContains('Đang do admin khác xử lý', $listB['body']);

                $csrfB = $adminB->extractCsrf($listB['body']);
                $paidB = $adminB->postForm('admin.php?section=wallet_withdrawals', [
                    'csrf' => $csrfB,
                    'action' => 'admin_wallet_withdraw_paid',
                    'id' => (string)$wid,
                    'bank_reference' => $db->uniq('WHIJACK'),
                ]);
                Assertions::assertHttpStatus(200, $paidB);
                Assertions::assertErrorBanner($paidB);

                $rejB = $adminB->postForm('admin.php?section=wallet_withdrawals', [
                    'csrf' => $csrfB,
                    'action' => 'admin_wallet_withdraw_reject',
                    'id' => (string)$wid,
                    'reason' => 'Hijack reject',
                ]);
                Assertions::assertHttpStatus(200, $rejB);
                Assertions::assertErrorBanner($rejB);

                $wRow = Assertions::assertDbRow($db->pdo(), 'SELECT status, handled_by FROM wallet_withdrawals WHERE id = ?', [$wid]);
                Assertions::assertSame('processing', (string)$wRow['status']);
                Assertions::assertSame($idA, (int)$wRow['handled_by']);
                Assertions::assertSame(50000, (int)$db->scalar('SELECT balance FROM wallet_accounts WHERE user_id = ?', [$uId]));
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'WAL-T2-02',
        2,
        'wallet',
        'Duplicate bank_reference rejected across vendor & wallet receipts',
        ['ORIGINAL_REQUEST', 'PROJECT.md F9'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $adminId = $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                $vUid = $db->createUser(['role' => 'vendor', 'status' => 1]);
                $vid = $db->createVendor($vUid, ['status' => 'approved']);
                $dupRef = $db->uniq('REF_VND');
                $pid = $db->createVendorPayout($vid, 60000, [
                    'status' => 'paid',
                    'handled_by' => $adminId,
                    'bank_reference' => $dupRef,
                ]);
                $db->createWithdrawalBankReceipt($dupRef, 'vendor', $pid);

                $uEmail = $db->uniq('wdupref') . '@e2e.test';
                $uId = $db->createUser(['email' => $uEmail, 'role' => 'client', 'status' => 1]);
                $db->createWalletAccount($uId, 50000);
                $wid = $db->createWalletWithdrawal($uId, 60000, [
                    'status' => 'processing',
                    'handled_by' => $adminId,
                ]);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                $list = $admin->get('admin.php', ['section' => 'wallet_withdrawals', 'q' => $uEmail]);
                $res = $admin->submitForm($list['body'], 'admin_wallet_withdraw_paid', ['bank_reference' => $dupRef], [], false, ['id' => (string)$wid]);
                Assertions::assertHttpStatus(200, $res);
                Assertions::assertErrorBanner($res, 'Dữ liệu đã tồn tại hoặc bị ràng buộc.');
                Assertions::assertSame('processing', $db->scalar('SELECT status FROM wallet_withdrawals WHERE id = ?', [$wid]));
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'WAL-T2-03',
        2,
        'wallet',
        'Missing debit hold transaction (wallet_withdrawal) blocks claim & reject',
        ['ORIGINAL_REQUEST', 'PROJECT.md F9'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                $uEmail = $db->uniq('nohold') . '@e2e.test';
                $uId = $db->createUser(['email' => $uEmail, 'role' => 'client', 'status' => 1]);
                $db->createWalletAccount($uId, 100000);
                $wid = $db->createWalletWithdrawal($uId, 50000, [
                    'status' => 'pending',
                    'with_hold_tx' => false,
                ]);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                $list = $admin->get('admin.php', ['section' => 'wallet_withdrawals', 'q' => $uEmail]);
                $claim = $admin->submitForm($list['body'], 'admin_wallet_withdraw_claim', [], [], false, ['id' => (string)$wid]);
                Assertions::assertHttpStatus(200, $claim);
                Assertions::assertErrorBanner($claim, 'Chưa tìm thấy khoản tiền giữ cho yêu cầu này.');

                $rej = $admin->submitForm($list['body'], 'admin_wallet_withdraw_reject', ['reason' => 'Fake reject'], [], false, ['id' => (string)$wid]);
                Assertions::assertHttpStatus(200, $rej);
                Assertions::assertErrorBanner($rej, 'Chưa tìm thấy khoản tiền giữ cho yêu cầu này.');

                Assertions::assertSame(100000, (int)$db->scalar('SELECT balance FROM wallet_accounts WHERE user_id = ?', [$uId]));
                Assertions::assertSame('pending', $db->scalar('SELECT status FROM wallet_withdrawals WHERE id = ?', [$wid]));
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'WAL-T2-04',
        2,
        'wallet',
        'Wallet paid/reject bounds & double-reject refund prevention',
        ['ORIGINAL_REQUEST', 'PROJECT.md F9'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $adminId = $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                $uEmail = $db->uniq('walbva') . '@e2e.test';
                $uId = $db->createUser(['email' => $uEmail, 'role' => 'client', 'status' => 1]);
                $db->createWalletAccount($uId, 100000);
                $procId = $db->createWalletWithdrawal($uId, 60000, ['status' => 'processing', 'handled_by' => $adminId]);
                $rejId = $db->createWalletWithdrawal($uId, 40000, [
                    'status' => 'rejected',
                    'handled_by' => $adminId,
                    'rejection_reason' => 'Already rejected',
                ]);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);
                $list = $admin->get('admin.php', ['section' => 'wallet_withdrawals', 'q' => $uEmail]);
                $csrf = $admin->extractCsrf($list['body']);

                foreach (['', str_repeat('B', 121)] as $badRef) {
                    $r = $admin->postForm('admin.php?section=wallet_withdrawals', [
                        'csrf' => $csrf,
                        'action' => 'admin_wallet_withdraw_paid',
                        'id' => (string)$procId,
                        'bank_reference' => $badRef,
                    ]);
                    Assertions::assertHttpStatus(200, $r);
                    Assertions::assertErrorBanner($r);
                }

                foreach (['', str_repeat('R', 256)] as $badReason) {
                    $r = $admin->postForm('admin.php?section=wallet_withdrawals', [
                        'csrf' => $csrf,
                        'action' => 'admin_wallet_withdraw_reject',
                        'id' => (string)$procId,
                        'reason' => $badReason,
                    ]);
                    Assertions::assertHttpStatus(200, $r);
                    Assertions::assertErrorBanner($r);
                }

                $reReject = $admin->postForm('admin.php?section=wallet_withdrawals', [
                    'csrf' => $csrf,
                    'action' => 'admin_wallet_withdraw_reject',
                    'id' => (string)$rejId,
                    'reason' => 'Double credit attempt',
                ]);
                Assertions::assertHttpStatus(200, $reReject);
                Assertions::assertErrorBanner($reReject);
                Assertions::assertSame(100000, (int)$db->scalar('SELECT balance FROM wallet_accounts WHERE user_id = ?', [$uId]));
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'WAL-T2-05',
        2,
        'wallet',
        'wallet_withdraw_detail missing ID returns 404 & no delete action allowed',
        ['ORIGINAL_REQUEST', 'PROJECT.md F9'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);
                $uId = $db->createUser(['role' => 'client', 'status' => 1]);
                $db->createWalletAccount($uId, 50000);
                $wid = $db->createWalletWithdrawal($uId, 50000, ['status' => 'pending']);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                $validDetail = $admin->get('admin.php', ['section' => 'wallet_withdraw_detail', 'id' => $wid]);
                Assertions::assertHttpStatus(200, $validDetail, 'Expected 200 on valid seeded wallet_withdraw_detail');
                Assertions::assertHttpStatus(404, $admin->get('admin.php', ['section' => 'wallet_withdraw_detail', 'id' => 999999999]));

                $list = $admin->get('admin.php', ['section' => 'wallet_withdrawals']);
                $csrf = $admin->extractCsrf($list['body']);
                $delRes = $admin->postForm('admin.php?section=wallet_withdrawals', [
                    'csrf' => $csrf,
                    'action' => 'admin_wallet_withdraw_delete',
                    'id' => (string)$wid,
                ]);
                Assertions::assertHttpStatus(200, $delRes);
                Assertions::assertErrorBanner($delRes);
                Assertions::assertDbRow($db->pdo(), 'SELECT id FROM wallet_withdrawals WHERE id = ?', [$wid]);
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'WAL-T2-06',
        2,
        'wallet',
        'RBAC & CSRF guard on wallet withdrawal admin actions',
        ['ORIGINAL_REQUEST', 'PROJECT.md F9'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'Pass1234!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                $cEmail = $db->uniq('wc') . '@e2e.test';
                $uId = $db->createUser(['email' => $cEmail, 'plain_password' => $pass, 'role' => 'client', 'status' => 1]);
                $db->createWalletAccount($uId, 50000);
                $wid = $db->createWalletWithdrawal($uId, 50000, ['status' => 'pending']);

                /** @var CgiClient $buyer */
                $buyer = ($ctx['cgi'])();
                $home = $buyer->loginAndFollow($cEmail, $pass);
                $cCsrf = $buyer->extractCsrf($home['body']);
                $r1 = $buyer->postForm('admin.php?section=wallet_withdrawals', [
                    'csrf' => $cCsrf,
                    'action' => 'admin_wallet_withdraw_claim',
                    'id' => (string)$wid,
                ]);
                Assertions::assertHttpStatus(403, $r1);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);
                $r2 = $admin->postForm('admin.php?section=wallet_withdrawals', [
                    'csrf' => 'invalid_csrf',
                    'action' => 'admin_wallet_withdraw_reject',
                    'id' => (string)$wid,
                    'reason' => 'Bad CSRF',
                ]);
                Assertions::assertHttpStatus(200, $r2);
                Assertions::assertErrorBanner($r2, 'Phiên xác thực không hợp lệ. Hãy tải lại trang.');
                Assertions::assertSame('pending', $db->scalar('SELECT status FROM wallet_withdrawals WHERE id = ?', [$wid]));
            } finally {
                $db->cleanup();
            }
        }
    );
};
