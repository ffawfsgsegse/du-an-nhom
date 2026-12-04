<?php
declare(strict_types=1);

return static function (TestRegistry $registry): void {
    // ------------------------------------------------------------------
    // Feature: vendors (Tier 1)
    // ------------------------------------------------------------------

    $registry->register(
        'VND-T1-01',
        1,
        'vendors',
        'List, search, status filter & pagination across >25 vendors',
        ['ORIGINAL_REQUEST', 'PROJECT.md F6'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                $tag = $db->prefix() . 'vnd_';
                $targetShop = '';
                $statuses = ['pending', 'approved', 'rejected'];
                for ($i = 1; $i <= 27; $i++) {
                    $u = $db->createUser(['role' => $i % 3 === 1 ? 'vendor' : 'client', 'status' => 1]);
                    $st = $statuses[$i % 3];
                    $shop = sprintf('%sShop_%02d', $tag, $i);
                    $db->createVendor($u, ['shop_name' => $shop, 'status' => $st]);
                    if ($st === 'approved' && $targetShop === '') {
                        $targetShop = $shop;
                    }
                }

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                $p1 = $admin->get('admin.php', ['section' => 'vendors', 'q' => $tag]);
                Assertions::assertHttpStatus(200, $p1);
                Assertions::assertContains('Trang 1 / 2', $p1['body']);
                Assertions::assertSame(25, substr_count($p1['body'], 'data-admin-row'));

                ['href' => $page2Href, 'param' => $pgParam] = $admin->resolvePaginationPage2($p1['body'], 'VND-T1-01');
                $p2Link = $admin->get($page2Href);
                Assertions::assertHttpStatus(200, $p2Link);
                Assertions::assertContains('Trang 2 / 2', $p2Link['body']);
                Assertions::assertSame(2, substr_count($p2Link['body'], 'data-admin-row'));

                $p2Direct = $admin->get('admin.php', ['section' => 'vendors', 'q' => $tag, $pgParam => 2]);
                Assertions::assertHttpStatus(200, $p2Direct);
                Assertions::assertContains('Trang 2 / 2', $p2Direct['body']);

                $filtered = $admin->get('admin.php', ['section' => 'vendors', 'q' => $targetShop, 'status' => 'approved']);
                Assertions::assertHttpStatus(200, $filtered);
                Assertions::assertContains($targetShop, $filtered['body']);
                Assertions::assertContains('1 hồ sơ', $filtered['body']);
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'VND-T1-02',
        1,
        'vendors',
        'Approve pending vendor & promote owner users.role from client to vendor',
        ['ORIGINAL_REQUEST', 'PROJECT.md F6'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'Pass1234!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                $ownerEmail = $db->uniq('owner') . '@e2e.test';
                $ownerId = $db->createUser(['email' => $ownerEmail, 'plain_password' => $pass, 'role' => 'client', 'status' => 1]);
                $shopName = $db->uniq('PendingShop');
                $vid = $db->createVendor($ownerId, ['shop_name' => $shopName, 'status' => 'pending']);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                /** @var CgiClient $owner */
                $owner = ($ctx['cgi'])();
                $owner->loginAndFollow($ownerEmail, $pass);
                Assertions::assertHttpStatus(403, $owner->get('index.php', ['page' => 'vendor_dashboard']));

                $list = $admin->get('admin.php', ['section' => 'vendors', 'q' => $shopName]);
                $post = $admin->submitForm($list['body'], 'admin_vendor_review', [], [], false, [
                    'id' => (string)$vid,
                    'status' => 'approved',
                ]);
                Assertions::assertRedirectTo('admin.php?section=vendors', $post);
                $after = $admin->followRedirects($post);
                Assertions::assertFlashSuccess($after, 'Đã cập nhật trạng thái gian hàng.');

                Assertions::assertSame('approved', $db->scalar('SELECT status FROM vendors WHERE id = ?', [$vid]));
                Assertions::assertSame('vendor', $db->scalar('SELECT role FROM users WHERE id = ?', [$ownerId]));

                Assertions::assertHttpStatus(200, $owner->get('index.php', ['page' => 'vendor_dashboard']));
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'VND-T1-03',
        1,
        'vendors',
        'Reject pending vendor without promoting client role',
        ['ORIGINAL_REQUEST', 'PROJECT.md F6'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'Pass1234!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                $ownerEmail = $db->uniq('rej_owner') . '@e2e.test';
                $ownerId = $db->createUser(['email' => $ownerEmail, 'plain_password' => $pass, 'role' => 'client', 'status' => 1]);
                $shopName = $db->uniq('RejectShop');
                $vid = $db->createVendor($ownerId, ['shop_name' => $shopName, 'status' => 'pending']);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                $list = $admin->get('admin.php', ['section' => 'vendors', 'q' => $shopName]);
                $post = $admin->submitForm($list['body'], 'admin_vendor_review', [], [], false, [
                    'id' => (string)$vid,
                    'status' => 'rejected',
                ]);
                Assertions::assertRedirectTo('admin.php?section=vendors', $post);
                $after = $admin->followRedirects($post);
                Assertions::assertFlashSuccess($after, 'Đã cập nhật trạng thái gian hàng.');

                Assertions::assertSame('rejected', $db->scalar('SELECT status FROM vendors WHERE id = ?', [$vid]));
                Assertions::assertSame('client', $db->scalar('SELECT role FROM users WHERE id = ?', [$ownerId]));

                /** @var CgiClient $owner */
                $owner = ($ctx['cgi'])();
                $owner->loginAndFollow($ownerEmail, $pass);
                Assertions::assertHttpStatus(403, $owner->get('index.php', ['page' => 'vendor_dashboard']));
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'VND-T1-04',
        1,
        'vendors',
        'Admin create vendor via vendor_edit for eligible client user',
        ['PROJECT.md F6'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                $eligibleId = $db->createUser(['role' => 'client', 'status' => 1]);
                $shopName = $db->uniq('CreatedShop');

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                $editPage = $admin->get('admin.php', ['section' => 'vendor_edit']);
                Assertions::assertHttpStatus(200, $editPage);
                $form = $admin->findFormByFields($editPage['body'], ['user_id', 'shop_name', 'address']);

                $post = $admin->submitParsedForm($form, null, [
                    'user_id' => (string)$eligibleId,
                    'shop_name' => $shopName,
                    'address' => '456 Nguyen Trai, Thanh Xuan, Ha Noi',
                    'printer_capacity' => '6 may SLA',
                    'bank_name' => 'Techcombank',
                    'bank_account' => '190399887766',
                    'bank_account_holder' => 'TRAN E2E',
                    'status' => 'approved',
                ]);
                Assertions::assertRedirectTo('admin.php?section=vendors', $post);
                $after = $admin->followRedirects($post);
                Assertions::assertFlashSuccess($after);

                $vRow = Assertions::assertDbRow($db->pdo(), 'SELECT * FROM vendors WHERE shop_name = ?', [$shopName]);
                $db->trackVendor((int)$vRow['id']);
                Assertions::assertSame($eligibleId, (int)$vRow['user_id']);
                Assertions::assertSame('approved', (string)$vRow['status']);
                Assertions::assertSame('vendor', $db->scalar('SELECT role FROM users WHERE id = ?', [$eligibleId]));
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'VND-T1-05',
        1,
        'vendors',
        'Admin edit vendor (syncing user role on reject) & inspect vendor_detail',
        ['PROJECT.md F6'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                $ownerName = $db->uniq('OwnerName');
                $ownerId = $db->createUser(['full_name' => $ownerName, 'role' => 'vendor', 'status' => 1]);
                $vid = $db->createVendor($ownerId, ['status' => 'approved']);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                $editPage = $admin->get('admin.php', ['section' => 'vendor_edit', 'id' => $vid]);
                Assertions::assertHttpStatus(200, $editPage);
                $form = $admin->findFormByFields($editPage['body'], ['shop_name', 'address']);

                $newShop = $db->uniq('EditedShop');
                $post = $admin->submitParsedForm($form, null, [
                    'shop_name' => $newShop,
                    'bank_account_holder' => 'HOANG EDITED',
                    'status' => 'rejected',
                ]);
                Assertions::assertRedirectTo('admin.php?section=vendors', $post);
                $after = $admin->followRedirects($post);
                Assertions::assertFlashSuccess($after);

                $vRow = Assertions::assertDbRow($db->pdo(), 'SELECT * FROM vendors WHERE id = ?', [$vid]);
                Assertions::assertSame($newShop, (string)$vRow['shop_name']);
                Assertions::assertSame('HOANG EDITED', (string)$vRow['bank_account_holder']);
                Assertions::assertSame('rejected', (string)$vRow['status']);
                Assertions::assertSame('client', $db->scalar('SELECT role FROM users WHERE id = ?', [$ownerId]));

                $detail = $admin->get('admin.php', ['section' => 'vendor_detail', 'id' => $vid]);
                Assertions::assertHttpStatus(200, $detail);
                Assertions::assertContains($newShop, $detail['body']);
                Assertions::assertContains($ownerName, $detail['body']);
                Assertions::assertContains('HOANG EDITED', $detail['body']);
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'VND-T1-06',
        1,
        'vendors',
        'Admin guarded delete of unused vendor reverts user role to client',
        ['PROJECT.md F6'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                $ownerId = $db->createUser(['role' => 'vendor', 'status' => 1]);
                $shopName = $db->uniq('DelVendor');
                $vid = $db->createVendor($ownerId, ['shop_name' => $shopName, 'status' => 'approved']);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                $detail = $admin->get('admin.php', ['section' => 'vendor_detail', 'id' => $vid]);
                $list = $admin->get('admin.php', ['section' => 'vendors', 'q' => $shopName]);
                $formHtml = $detail['status'] === 200 && str_contains($detail['body'], 'admin_vendor_delete')
                    ? $detail['body']
                    : $list['body'];

                $post = $admin->submitForm($formHtml, 'admin_vendor_delete', [], [], false, ['id' => (string)$vid]);
                Assertions::assertRedirectTo('admin.php?section=vendors', $post);
                $after = $admin->followRedirects($post);
                Assertions::assertFlashSuccess($after);
                Assertions::assertDbMissing($db->pdo(), 'SELECT id FROM vendors WHERE id = ?', [$vid]);
                Assertions::assertSame('client', $db->scalar('SELECT role FROM users WHERE id = ?', [$ownerId]));
            } finally {
                $db->cleanup();
            }
        }
    );

    // ------------------------------------------------------------------
    // Feature: users (Tier 1)
    // ------------------------------------------------------------------

    $registry->register(
        'USR-T1-01',
        1,
        'users',
        'List, search, role/status filters & pagination across >25 users',
        ['ORIGINAL_REQUEST', 'PROJECT.md F7'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                $tag = $db->prefix() . 'usr_';
                $targetEmail = '';
                for ($i = 1; $i <= 28; $i++) {
                    $role = $i % 2 === 0 ? 'vendor' : 'client';
                    $status = $i % 4 === 0 ? 0 : 1;
                    $uEmail = sprintf('%s%02d@e2e.test', $tag, $i);
                    $db->createUser([
                        'full_name' => sprintf('%sUser_%02d', $tag, $i),
                        'email' => $uEmail,
                        'role' => $role,
                        'status' => $status,
                    ]);
                    if ($role === 'vendor' && $status === 0 && $targetEmail === '') {
                        $targetEmail = $uEmail;
                    }
                }

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                $p1 = $admin->get('admin.php', ['section' => 'users', 'q' => $tag]);
                Assertions::assertHttpStatus(200, $p1);
                Assertions::assertContains('Trang 1 / 2', $p1['body']);
                Assertions::assertSame(25, substr_count($p1['body'], 'data-admin-row'));

                ['href' => $page2Href, 'param' => $pgParam] = $admin->resolvePaginationPage2($p1['body'], 'USR-T1-01');
                $p2Link = $admin->get($page2Href);
                Assertions::assertHttpStatus(200, $p2Link);
                Assertions::assertContains('Trang 2 / 2', $p2Link['body']);
                Assertions::assertSame(3, substr_count($p2Link['body'], 'data-admin-row'));

                $p2Direct = $admin->get('admin.php', ['section' => 'users', 'q' => $tag, $pgParam => 2]);
                Assertions::assertHttpStatus(200, $p2Direct);
                Assertions::assertContains('Trang 2 / 2', $p2Direct['body']);

                $filtered = $admin->get('admin.php', [
                    'section' => 'users',
                    'q' => $targetEmail,
                    'role' => 'vendor',
                    'status' => 'locked',
                ]);
                Assertions::assertHttpStatus(200, $filtered);
                Assertions::assertContains($targetEmail, $filtered['body']);
                Assertions::assertContains('1 tài khoản', $filtered['body']);
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'USR-T1-02',
        1,
        'users',
        'Lock & unlock client user triggers live session invalidation and recovery',
        ['ORIGINAL_REQUEST', 'PROJECT.md F7'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'UserPass123!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                $clientEmail = $db->uniq('client') . '@e2e.test';
                $cid = $db->createUser(['email' => $clientEmail, 'plain_password' => $pass, 'role' => 'client', 'status' => 1]);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                /** @var CgiClient $buyer */
                $buyer = ($ctx['cgi'])();
                $buyer->loginAndFollow($clientEmail, $pass);
                Assertions::assertHttpStatus(200, $buyer->get('index.php', ['page' => 'my_orders']));

                // Lock client
                $uList1 = $admin->get('admin.php', ['section' => 'users', 'q' => $clientEmail]);
                $lockPost = $admin->submitForm($uList1['body'], 'admin_user_toggle', [], [], false, ['id' => (string)$cid]);
                Assertions::assertRedirectTo('admin.php?section=users', $lockPost);
                $afterLock = $admin->followRedirects($lockPost);
                Assertions::assertFlashSuccess($afterLock, 'Đã cập nhật tài khoản.');
                Assertions::assertSame(0, (int)$db->scalar('SELECT status FROM users WHERE id = ?', [$cid]));

                // Existing client session is invalidated immediately
                $kicked = $buyer->get('index.php', ['page' => 'my_orders']);
                Assertions::assertRedirectTo('index.php?page=login', $kicked);

                // Re-login blocked while locked
                $blockedLogin = $buyer->login($clientEmail, $pass);
                Assertions::assertHttpStatus(200, $blockedLogin);
                Assertions::assertErrorBanner($blockedLogin, 'Email hoặc mật khẩu không chính xác.');

                // Unlock client
                $uList2 = $admin->get('admin.php', ['section' => 'users', 'q' => $clientEmail]);
                $unlockPost = $admin->submitForm($uList2['body'], 'admin_user_toggle', [], [], false, ['id' => (string)$cid]);
                Assertions::assertRedirectTo('admin.php?section=users', $unlockPost);
                Assertions::assertSame(1, (int)$db->scalar('SELECT status FROM users WHERE id = ?', [$cid]));

                $relogin = $buyer->login($clientEmail, $pass);
                Assertions::assertRedirectTo('index.php?page=home', $relogin);
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'USR-T1-03',
        1,
        'users',
        'Admin create client/vendor user via user_edit & verify login',
        ['PROJECT.md F7'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                $newEmail = $db->uniq('newusr') . '@e2e.test';
                $newPass = 'StrongPass123!';
                $editPage = $admin->get('admin.php', ['section' => 'user_edit']);
                Assertions::assertHttpStatus(200, $editPage);
                $form = $admin->findFormByFields($editPage['body'], ['full_name', 'email', 'role', 'password']);

                $post = $admin->submitParsedForm($form, null, [
                    'full_name' => 'Nguyen Van Moi',
                    'email' => $newEmail,
                    'phone' => '0988776655',
                    'role' => 'client',
                    'status' => '1',
                    'password' => $newPass,
                ]);
                Assertions::assertRedirectTo('admin.php?section=users', $post);
                $after = $admin->followRedirects($post);
                Assertions::assertFlashSuccess($after);

                $row = Assertions::assertDbRow($db->pdo(), 'SELECT * FROM users WHERE email = ?', [$newEmail]);
                $db->trackUser((int)$row['id']);
                Assertions::assertSame('client', (string)$row['role']);
                Assertions::assertTrue(password_verify($newPass, (string)$row['password']), 'Password hash must match created password');

                /** @var CgiClient $createdCli */
                $createdCli = ($ctx['cgi'])();
                $loginRes = $createdCli->login($newEmail, $newPass);
                Assertions::assertRedirectTo('index.php?page=home', $loginRes);
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'USR-T1-04',
        1,
        'users',
        'Admin edit user with blank password preserves hash; non-blank resets password',
        ['PROJECT.md F7'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                $oldPass = 'OldPass123!';
                $newPass = 'NewPass1234!';
                $userEmail = $db->uniq('editusr') . '@e2e.test';
                $uid = $db->createUser(['email' => $userEmail, 'plain_password' => $oldPass, 'role' => 'client', 'status' => 1]);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                // Step 1: Edit profile with blank password
                $edit1 = $admin->get('admin.php', ['section' => 'user_edit', 'id' => $uid]);
                Assertions::assertHttpStatus(200, $edit1);
                $form1 = $admin->findFormByFields($edit1['body'], ['full_name', 'email', 'password']);
                $post1 = $admin->submitParsedForm($form1, null, [
                    'full_name' => 'Updated Name E2E',
                    'phone' => '0911223344',
                    'password' => '',
                ]);
                Assertions::assertRedirectTo('admin.php?section=users', $post1);

                /** @var CgiClient $buyer1 */
                $buyer1 = ($ctx['cgi'])();
                Assertions::assertRedirectTo('index.php?page=home', $buyer1->login($userEmail, $oldPass));

                // Step 2: Edit again with new non-blank password
                $edit2 = $admin->get('admin.php', ['section' => 'user_edit', 'id' => $uid]);
                $form2 = $admin->findFormByFields($edit2['body'], ['full_name', 'email', 'password']);
                $post2 = $admin->submitParsedForm($form2, null, [
                    'password' => $newPass,
                ]);
                Assertions::assertRedirectTo('admin.php?section=users', $post2);

                /** @var CgiClient $buyer2 */
                $buyer2 = ($ctx['cgi'])();
                Assertions::assertRedirectTo('index.php?page=home', $buyer2->login($userEmail, $newPass));
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'USR-T1-05',
        1,
        'users',
        'Inspect user_detail (profile, wallet, vendor, orders)',
        ['PROJECT.md F7'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                $uEmail = $db->uniq('detailusr') . '@e2e.test';
                $uid = $db->createUser(['email' => $uEmail, 'role' => 'vendor', 'status' => 1]);
                $db->createWalletAccount($uid, 50000);
                $shopName = $db->uniq('DetailUserShop');
                $vid = $db->createVendor($uid, ['shop_name' => $shopName, 'status' => 'approved']);
                $orderCode = strtoupper('E2E' . $db->runId() . 'DETUSR');
                $db->createOrder($uid, $vid, ['order_code' => $orderCode, 'total_amount' => 120000]);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                $res = $admin->get('admin.php', ['section' => 'user_detail', 'id' => $uid]);
                Assertions::assertHttpStatus(200, $res);
                Assertions::assertContains($uEmail, $res['body']);
                Assertions::assertContains('50.000', $res['body']);
                Assertions::assertContains($shopName, $res['body']);
                Assertions::assertContains($orderCode, $res['body']);
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'USR-T1-06',
        1,
        'users',
        'Admin guarded delete of clean non-admin user removes row',
        ['PROJECT.md F7'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                $targetEmail = $db->uniq('delusr') . '@e2e.test';
                $uid = $db->createUser(['email' => $targetEmail, 'role' => 'client', 'status' => 1]);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                $detail = $admin->get('admin.php', ['section' => 'user_detail', 'id' => $uid]);
                $list = $admin->get('admin.php', ['section' => 'users', 'q' => $targetEmail]);
                $formHtml = $detail['status'] === 200 && str_contains($detail['body'], 'admin_user_delete')
                    ? $detail['body']
                    : $list['body'];

                $post = $admin->submitForm($formHtml, 'admin_user_delete', [], [], false, ['id' => (string)$uid]);
                Assertions::assertRedirectTo('admin.php?section=users', $post);
                $after = $admin->followRedirects($post);
                Assertions::assertFlashSuccess($after);
                Assertions::assertDbMissing($db->pdo(), 'SELECT id FROM users WHERE id = ?', [$uid]);
            } finally {
                $db->cleanup();
            }
        }
    );

    // ------------------------------------------------------------------
    // Feature: orders (Tier 1)
    // ------------------------------------------------------------------

    $registry->register(
        'ORD-T1-01',
        1,
        'orders',
        'List, multi-filter (status, payment, shop, q) & pagination across >25 orders',
        ['ORIGINAL_REQUEST', 'PROJECT.md F8'],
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

                $tag = strtoupper('E2E' . $db->runId() . 'ORD');
                $targetCode = $tag . 'TARGETW';
                for ($i = 1; $i <= 28; $i++) {
                    $code = $i === 1 ? $targetCode : sprintf('%s%02d', $tag, $i);
                    $method = $i === 1 ? 'wallet' : ($i % 2 === 0 ? 'cod' : 'banking');
                    $status = $i === 1 ? 'pending' : ($i % 3 === 0 ? 'completed' : 'printing');
                    $db->createOrder($buyerId, $vid, [
                        'order_code' => $code,
                        'payment_method' => $method,
                        'order_status' => $status,
                    ]);
                }

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                $p1 = $admin->get('admin.php', ['section' => 'orders', 'q' => $tag]);
                Assertions::assertHttpStatus(200, $p1);
                Assertions::assertContains('Trang 1 / 2', $p1['body']);
                Assertions::assertSame(25, substr_count($p1['body'], 'data-admin-row'));

                ['href' => $page2Href, 'param' => $pgParam] = $admin->resolvePaginationPage2($p1['body'], 'ORD-T1-01');
                $p2Link = $admin->get($page2Href);
                Assertions::assertHttpStatus(200, $p2Link);
                Assertions::assertContains('Trang 2 / 2', $p2Link['body']);
                Assertions::assertSame(3, substr_count($p2Link['body'], 'data-admin-row'));

                $p2Direct = $admin->get('admin.php', ['section' => 'orders', 'q' => $tag, $pgParam => 2]);
                Assertions::assertHttpStatus(200, $p2Direct);
                Assertions::assertContains('Trang 2 / 2', $p2Direct['body']);

                $filtered = $admin->get('admin.php', [
                    'section' => 'orders',
                    'status' => 'pending',
                    'payment' => 'wallet',
                    'shop' => $vid,
                    'q' => $targetCode,
                ]);
                Assertions::assertHttpStatus(200, $filtered);
                Assertions::assertContains($targetCode, $filtered['body']);
                Assertions::assertContains('1 đơn hàng', $filtered['body']);
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'ORD-T1-02',
        1,
        'orders',
        'Inspect order_detail (items, shipping, payment, settlement, earnings)',
        ['PROJECT.md F8'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $adminId = $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                $buyerId = $db->createUser(['role' => 'client', 'status' => 1]);
                $vUid = $db->createUser(['role' => 'vendor', 'status' => 1]);
                $vid = $db->createVendor($vUid, ['status' => 'approved']);
                $cid = $db->createCategory(['status' => 1]);
                $mid = $db->createMaterial($vid);
                $prodName = $db->uniq('OrdDetProd');
                $pid = $db->createProduct($vid, $cid, $mid, ['name' => $prodName, 'price' => 175000]);

                $orderCode = strtoupper('E2E' . $db->runId() . 'ODET');
                $oid = $db->createOrder($buyerId, $vid, [
                    'order_code' => $orderCode,
                    'receiver_name' => 'Tran Thi Chi Tiet',
                    'receiver_phone' => '0987654321',
                    'total_amount' => 200000,
                    'shipping_fee' => 25000,
                    'payment_method' => 'cod',
                    'order_status' => 'completed',
                    'completed_at' => date('Y-m-d H:i:s'),
                ]);
                $db->createOrderItem($oid, $pid, ['quantity' => 1, 'unit_price' => 175000]);
                $db->createCodCollection($oid, $vUid);
                $stlRef = $db->uniq('STLREF');
                $db->createVendorOrderSettlement($oid, 200000, $adminId, $stlRef);
                $db->createVendorEarning($oid, $vid, 200000, ['status' => 'eligible', 'eligible_at' => date('Y-m-d H:i:s')]);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                $res = $admin->get('admin.php', ['section' => 'order_detail', 'id' => $oid]);
                Assertions::assertHttpStatus(200, $res);
                Assertions::assertContains($orderCode, $res['body']);
                Assertions::assertContains($prodName, $res['body']);
                Assertions::assertContains('Tran Thi Chi Tiet', $res['body']);
                Assertions::assertContains('25.000', $res['body']);
                Assertions::assertContains($stlRef, $res['body']);
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'ORD-T1-03',
        1,
        'orders',
        'Admin edit shipping contact while order_status is pending',
        ['PROJECT.md F8'],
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
                $oid = $db->createOrder($buyerId, $vid, ['order_status' => 'pending']);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                $detail = $admin->get('admin.php', ['section' => 'order_detail', 'id' => $oid]);
                Assertions::assertHttpStatus(200, $detail);
                $form = $admin->findFormByFields($detail['body'], ['receiver_name', 'receiver_phone', 'shipping_address']);

                $post = $admin->submitParsedForm($form, null, [
                    'receiver_name' => 'Pham Van Giao Moi',
                    'receiver_phone' => '0933445566',
                    'shipping_address' => '789 Le Loi, Quan 1, TP HCM',
                ]);
                Assertions::assertRedirectTo('order_detail', $post);
                $after = $admin->followRedirects($post);
                Assertions::assertFlashSuccess($after);

                $row = Assertions::assertDbRow($db->pdo(), 'SELECT receiver_name, receiver_phone, shipping_address FROM orders WHERE id = ?', [$oid]);
                Assertions::assertSame('Pham Van Giao Moi', (string)$row['receiver_name']);
                Assertions::assertSame('0933445566', (string)$row['receiver_phone']);
                Assertions::assertSame('789 Le Loi, Quan 1, TP HCM', (string)$row['shipping_address']);
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'ORD-T1-04',
        1,
        'orders',
        'Linear status advance pending -> printing -> shipping -> completed (COD)',
        ['PROJECT.md F8'],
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
                $oid = $db->createOrder($buyerId, $vid, [
                    'payment_method' => 'cod',
                    'order_status' => 'pending',
                    'total_amount' => 200000,
                ]);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                foreach (['printing', 'shipping', 'completed'] as $nextStage) {
                    $detail = $admin->get('admin.php', ['section' => 'order_detail', 'id' => $oid]);
                    Assertions::assertHttpStatus(200, $detail);

                    $forms = $admin->extractForms($detail['body']);
                    $statusForm = null;
                    foreach ($forms as $f) {
                        $act = (string)($f['fields']['action'] ?? '');
                        $hasStatusField = in_array('next_status', $f['all_field_names'], true)
                            || in_array('order_status', $f['all_field_names'], true)
                            || in_array('status', $f['all_field_names'], true);
                        if (str_contains($act, 'status') || ($hasStatusField && !in_array('receiver_name', $f['all_field_names'], true))) {
                            $statusForm = $f;
                            break;
                        }
                    }
                    Assertions::assertTrue($statusForm !== null, "Could not find status advance form on order_detail for stage={$nextStage}");

                    $statusKey = in_array('next_status', $statusForm['all_field_names'], true)
                        ? 'next_status'
                        : (in_array('order_status', $statusForm['all_field_names'], true) ? 'order_status' : 'status');

                    $post = $admin->submitParsedForm($statusForm, null, [$statusKey => $nextStage]);
                    Assertions::assertRedirectTo('order_detail', $post);
                    $after = $admin->followRedirects($post);
                    Assertions::assertFlashSuccess($after);
                    Assertions::assertSame($nextStage, $db->scalar('SELECT order_status FROM orders WHERE id = ?', [$oid]));
                }

                $oRow = Assertions::assertDbRow($db->pdo(), 'SELECT order_status, completed_at FROM orders WHERE id = ?', [$oid]);
                Assertions::assertSame('completed', (string)$oRow['order_status']);
                Assertions::assertTrue($oRow['completed_at'] !== null, 'completed_at must be set on completion');

                Assertions::assertDbRow($db->pdo(), 'SELECT id FROM cod_collections WHERE order_id = ?', [$oid]);
                $earn = Assertions::assertDbRow($db->pdo(), 'SELECT * FROM vendor_earnings WHERE order_id = ?', [$oid]);
                Assertions::assertSame(200000, (int)$earn['gross_amount']);
                Assertions::assertSame(10000, (int)$earn['platform_fee']);
                Assertions::assertSame(190000, (int)$earn['net_amount']);
                Assertions::assertSame('held', (string)$earn['status']);
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'ORD-T1-05',
        1,
        'orders',
        'Transactional cancel of pending COD order restores product stock',
        ['PROJECT.md F8'],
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
                $cid = $db->createCategory(['status' => 1]);
                $mid = $db->createMaterial($vid);
                $pid = $db->createProduct($vid, $cid, $mid, ['stock' => 5]);
                $oid = $db->createOrder($buyerId, $vid, ['payment_method' => 'cod', 'order_status' => 'pending']);
                $db->createOrderItem($oid, $pid, ['quantity' => 2, 'unit_price' => 150000]);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                $detail = $admin->get('admin.php', ['section' => 'order_detail', 'id' => $oid]);
                Assertions::assertHttpStatus(200, $detail);
                $cancelForm = null;
                foreach ($admin->extractForms($detail['body']) as $f) {
                    $act = (string)($f['fields']['action'] ?? '');
                    if (str_contains($act, 'cancel')) {
                        $cancelForm = $f;
                        break;
                    }
                    foreach ($f['buttons'] as $b) {
                        if ($b['name'] === 'action' && str_contains($b['value'], 'cancel')) {
                            $cancelForm = $f;
                            $cancelForm['fields']['action'] = $b['value'];
                            break 2;
                        }
                    }
                }
                Assertions::assertTrue($cancelForm !== null, 'Could not find cancel form on order_detail');

                $post = $admin->submitParsedForm($cancelForm);
                Assertions::assertRedirectTo('order_detail', $post);
                $after = $admin->followRedirects($post);
                Assertions::assertFlashSuccess($after);

                Assertions::assertSame('cancelled', $db->scalar('SELECT order_status FROM orders WHERE id = ?', [$oid]));
                Assertions::assertSame(7, (int)$db->scalar('SELECT stock FROM products WHERE id = ?', [$pid]));
                Assertions::assertDbMissing($db->pdo(), 'SELECT order_id FROM vendor_earnings WHERE order_id = ?', [$oid]);
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'ORD-T1-06',
        1,
        'orders',
        'Transactional cancel of pending wallet order restores stock & credits wallet',
        ['PROJECT.md F8'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);
                $buyerId = $db->createUser(['role' => 'client', 'status' => 1]);
                $db->createWalletAccount($buyerId, 100000);
                $vUid = $db->createUser(['role' => 'vendor', 'status' => 1]);
                $vid = $db->createVendor($vUid, ['status' => 'approved']);
                $cid = $db->createCategory(['status' => 1]);
                $mid = $db->createMaterial($vid);
                $pid = $db->createProduct($vid, $cid, $mid, ['stock' => 4]);

                $oid = $db->createOrder($buyerId, $vid, [
                    'payment_method' => 'wallet',
                    'order_status' => 'pending',
                    'total_amount' => 150000,
                ]);
                $db->createOrderItem($oid, $pid, ['quantity' => 1, 'unit_price' => 150000]);
                $db->createWalletTransaction(
                    $buyerId,
                    'debit',
                    150000,
                    100000,
                    'order_payment',
                    'orders',
                    $oid,
                    'Thanh toán đơn #' . $oid
                );

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                $detail = $admin->get('admin.php', ['section' => 'order_detail', 'id' => $oid]);
                Assertions::assertHttpStatus(200, $detail);
                $cancelForm = null;
                foreach ($admin->extractForms($detail['body']) as $f) {
                    $act = (string)($f['fields']['action'] ?? '');
                    if (str_contains($act, 'cancel')) {
                        $cancelForm = $f;
                        break;
                    }
                    foreach ($f['buttons'] as $b) {
                        if ($b['name'] === 'action' && str_contains($b['value'], 'cancel')) {
                            $cancelForm = $f;
                            $cancelForm['fields']['action'] = $b['value'];
                            break 2;
                        }
                    }
                }
                Assertions::assertTrue($cancelForm !== null, 'Could not find cancel form on order_detail');

                $post = $admin->submitParsedForm($cancelForm);
                Assertions::assertRedirectTo('order_detail', $post);
                $after = $admin->followRedirects($post);
                Assertions::assertFlashSuccess($after);

                Assertions::assertSame('cancelled', $db->scalar('SELECT order_status FROM orders WHERE id = ?', [$oid]));
                Assertions::assertSame(5, (int)$db->scalar('SELECT stock FROM products WHERE id = ?', [$pid]));
                Assertions::assertSame(250000, (int)$db->scalar('SELECT balance FROM wallet_accounts WHERE user_id = ?', [$buyerId]));
                $refund = Assertions::assertDbRow(
                    $db->pdo(),
                    "SELECT * FROM wallet_transactions WHERE user_id = ? AND type = 'order_refund' AND reference_type = 'orders' AND reference_id = ?",
                    [$buyerId, $oid]
                );
                Assertions::assertSame(150000, (int)$refund['amount']);
                Assertions::assertSame('credit', (string)$refund['direction']);
            } finally {
                $db->cleanup();
            }
        }
    );
};
