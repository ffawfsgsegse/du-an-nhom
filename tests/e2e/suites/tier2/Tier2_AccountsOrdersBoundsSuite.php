<?php
declare(strict_types=1);

return static function (TestRegistry $registry): void {
    // ------------------------------------------------------------------
    // Feature: vendors (Tier 2)
    // ------------------------------------------------------------------

    $registry->register(
        'VND-T2-01',
        2,
        'vendors',
        'Approving vendor owned by admin user preserves users.role = admin',
        ['ORIGINAL_REQUEST', 'PROJECT.md F6'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $adminEmail = $db->uniq('admin1') . '@e2e.test';
                $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                $admin2Id = $db->createUser(['role' => 'admin', 'status' => 1]);
                $shopName = $db->uniq('AdminOwnedShop');
                $vid = $db->createVendor($admin2Id, ['shop_name' => $shopName, 'status' => 'pending']);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                $list = $admin->get('admin.php', ['section' => 'vendors', 'q' => $shopName]);
                $post = $admin->submitForm($list['body'], 'admin_vendor_review', [], [], false, [
                    'id' => (string)$vid,
                    'status' => 'approved',
                ]);
                Assertions::assertRedirectTo('admin.php?section=vendors', $post);
                Assertions::assertSame('approved', $db->scalar('SELECT status FROM vendors WHERE id = ?', [$vid]));
                Assertions::assertSame('admin', $db->scalar('SELECT role FROM users WHERE id = ?', [$admin2Id]));
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'VND-T2-02',
        2,
        'vendors',
        'Invalid review status or nonexistent vendor ID rejected cleanly',
        ['ORIGINAL_REQUEST', 'PROJECT.md F6'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                $uId = $db->createUser(['role' => 'client', 'status' => 1]);
                $vid = $db->createVendor($uId, ['status' => 'pending']);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                $list = $admin->get('admin.php', ['section' => 'vendors']);
                $csrf = $admin->extractCsrf($list['body']);

                $badStatus = $admin->postForm('admin.php?section=vendors', [
                    'csrf' => $csrf,
                    'action' => 'admin_vendor_review',
                    'id' => (string)$vid,
                    'status' => 'hacked',
                ]);
                Assertions::assertHttpStatus(200, $badStatus);
                Assertions::assertErrorBanner($badStatus, 'Trạng thái duyệt không hợp lệ.');
                Assertions::assertSame('pending', $db->scalar('SELECT status FROM vendors WHERE id = ?', [$vid]));

                $missingVendor = $admin->postForm('admin.php?section=vendors', [
                    'csrf' => $csrf,
                    'action' => 'admin_vendor_review',
                    'id' => '999999999',
                    'status' => 'approved',
                ]);
                Assertions::assertHttpStatus(200, $missingVendor);
                Assertions::assertErrorBanner($missingVendor, 'Không tìm thấy gian hàng.');
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'VND-T2-03',
        2,
        'vendors',
        'Guarded vendor delete blocked when vendor has materials or orders',
        ['PROJECT.md F6'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                // Vendor 1 with material
                $u1 = $db->createUser(['role' => 'vendor', 'status' => 1]);
                $vWithMat = $db->createVendor($u1, ['status' => 'approved']);
                $db->createMaterial($vWithMat);

                // Vendor 2 with order
                $u2 = $db->createUser(['role' => 'vendor', 'status' => 1]);
                $vWithOrder = $db->createVendor($u2, ['status' => 'approved']);
                $buyerId = $db->createUser(['role' => 'client', 'status' => 1]);
                $db->createOrder($buyerId, $vWithOrder, ['order_status' => 'pending']);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                $list = $admin->get('admin.php', ['section' => 'vendors']);
                $csrf = $admin->extractCsrf($list['body']);

                foreach ([$vWithMat, $vWithOrder] as $vid) {
                    $res = $admin->postForm('admin.php?section=vendors', [
                        'csrf' => $csrf,
                        'action' => 'admin_vendor_delete',
                        'id' => (string)$vid,
                    ]);
                    Assertions::assertHttpStatus(200, $res);
                    Assertions::assertErrorBanner($res);
                    Assertions::assertNotContains('Thao tác quản trị không hợp lệ.', $res['body']);
                    Assertions::assertDbRow($db->pdo(), 'SELECT id FROM vendors WHERE id = ?', [$vid]);
                }
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'VND-T2-04',
        2,
        'vendors',
        'Boundary validation & nonexistent ID 404 on vendor_edit and vendor_detail',
        ['PROJECT.md F6'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                $eligibleId = $db->createUser(['role' => 'client', 'status' => 1]);
                $takenUid = $db->createUser(['role' => 'vendor', 'status' => 1]);
                $db->createVendor($takenUid, ['status' => 'approved']);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                Assertions::assertHttpStatus(404, $admin->get('admin.php', ['section' => 'vendor_detail', 'id' => 999999999]));
                Assertions::assertHttpStatus(404, $admin->get('admin.php', ['section' => 'vendor_edit', 'id' => 999999999]));

                $editPage = $admin->get('admin.php', ['section' => 'vendor_edit']);
                Assertions::assertHttpStatus(200, $editPage);
                $form = $admin->findFormByFields($editPage['body'], ['user_id', 'shop_name', 'address']);

                // Too short shop_name (2 chars)
                $r1 = $admin->submitParsedForm($form, null, [
                    'user_id' => (string)$eligibleId,
                    'shop_name' => 'AB',
                    'address' => '123 Duong Hop Le, Ha Noi',
                ]);
                Assertions::assertHttpStatus(200, $r1);
                Assertions::assertErrorBanner($r1);

                // Too long shop_name (151 chars)
                $r2 = $admin->submitParsedForm($form, null, [
                    'user_id' => (string)$eligibleId,
                    'shop_name' => str_repeat('S', 151),
                    'address' => '123 Duong Hop Le, Ha Noi',
                ]);
                Assertions::assertHttpStatus(200, $r2);
                Assertions::assertErrorBanner($r2);

                // Too short address (4 chars)
                $r3 = $admin->submitParsedForm($form, null, [
                    'user_id' => (string)$eligibleId,
                    'shop_name' => $db->uniq('ValidShop'),
                    'address' => '1234',
                ]);
                Assertions::assertHttpStatus(200, $r3);
                Assertions::assertErrorBanner($r3);

                // Duplicate user_id already owning a vendor
                $dupShop = $db->uniq('DupOwnerShop');
                $r4 = $admin->submitParsedForm($form, null, [
                    'user_id' => (string)$takenUid,
                    'shop_name' => $dupShop,
                    'address' => '123 Duong Hop Le, Ha Noi',
                ]);
                Assertions::assertHttpStatus(200, $r4);
                Assertions::assertErrorBanner($r4);
                Assertions::assertDbMissing($db->pdo(), 'SELECT id FROM vendors WHERE shop_name = ?', [$dupShop]);
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'VND-T2-05',
        2,
        'vendors',
        'RBAC & CSRF rejection on vendor admin actions',
        ['ORIGINAL_REQUEST', 'PROJECT.md F6'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'Pass1234!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                $cEmail = $db->uniq('vc') . '@e2e.test';
                $vEmail = $db->uniq('vv') . '@e2e.test';
                $db->createUser(['email' => $cEmail, 'plain_password' => $pass, 'role' => 'client', 'status' => 1]);
                $vUid = $db->createUser(['email' => $vEmail, 'plain_password' => $pass, 'role' => 'vendor', 'status' => 1]);
                $db->createVendor($vUid, ['status' => 'approved']);

                $targetUid = $db->createUser(['role' => 'client', 'status' => 1]);
                $targetVid = $db->createVendor($targetUid, ['status' => 'pending']);

                foreach ([$cEmail, $vEmail] as $uEmail) {
                    /** @var CgiClient $cli */
                    $cli = ($ctx['cgi'])();
                    $home = $cli->loginAndFollow($uEmail, $pass);
                    $csrf = $cli->extractCsrf($home['body']);
                    $res = $cli->postForm('admin.php?section=vendors', [
                        'csrf' => $csrf,
                        'action' => 'admin_vendor_review',
                        'id' => (string)$targetVid,
                        'status' => 'approved',
                    ]);
                    Assertions::assertHttpStatus(403, $res);
                }

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);
                $badCsrf = $admin->postForm('admin.php?section=vendors', [
                    'csrf' => 'tampered_csrf',
                    'action' => 'admin_vendor_review',
                    'id' => (string)$targetVid,
                    'status' => 'approved',
                ]);
                Assertions::assertHttpStatus(200, $badCsrf);
                Assertions::assertErrorBanner($badCsrf, 'Phiên xác thực không hợp lệ. Hãy tải lại trang.');
                Assertions::assertSame('pending', $db->scalar('SELECT status FROM vendors WHERE id = ?', [$targetVid]));
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'VND-T2-06',
        2,
        'vendors',
        'Locking vendor owner hides storefront products & invalidates vendor_dashboard session',
        ['ORIGINAL_REQUEST', 'PROJECT.md F6/F7'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'Pass1234!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                $vEmail = $db->uniq('lockv') . '@e2e.test';
                $vUid = $db->createUser(['email' => $vEmail, 'plain_password' => $pass, 'role' => 'vendor', 'status' => 1]);
                $vid = $db->createVendor($vUid, ['status' => 'approved']);
                $cid = $db->createCategory(['status' => 1]);
                $mid = $db->createMaterial($vid);
                $prodName = $db->uniq('LockedVendorProd');
                $pid = $db->createProduct($vid, $cid, $mid, ['name' => $prodName, 'status' => 'active']);

                /** @var CgiClient $vendor */
                $vendor = ($ctx['cgi'])();
                $vendor->loginAndFollow($vEmail, $pass);
                Assertions::assertHttpStatus(200, $vendor->get('index.php', ['page' => 'vendor_dashboard']));

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);
                $uList = $admin->get('admin.php', ['section' => 'users', 'q' => $vEmail]);
                $lockPost = $admin->submitForm($uList['body'], 'admin_user_toggle', [], [], false, ['id' => (string)$vUid]);
                Assertions::assertRedirectTo('admin.php?section=users', $lockPost);

                /** @var CgiClient $guest */
                $guest = ($ctx['cgi'])();
                $cat = $guest->get('index.php', ['page' => 'catalog', 'q' => $prodName]);
                Assertions::assertNotContains($prodName, $cat['body']);
                Assertions::assertHttpStatus(404, $guest->get('index.php', ['page' => 'product', 'id' => $pid]));

                $vBlocked = $vendor->get('index.php', ['page' => 'vendor_dashboard']);
                Assertions::assertRedirectTo('index.php?page=login', $vBlocked);
            } finally {
                $db->cleanup();
            }
        }
    );

    // ------------------------------------------------------------------
    // Feature: users (Tier 2)
    // ------------------------------------------------------------------

    $registry->register(
        'USR-T2-01',
        2,
        'users',
        'Admin & self protection on admin_user_toggle UI and POST endpoint',
        ['ORIGINAL_REQUEST', 'PROJECT.md F7'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $emailA = $db->uniq('adminA') . '@e2e.test';
                $emailB = $db->uniq('adminB') . '@e2e.test';
                $idA = $db->createUser(['email' => $emailA, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);
                $idB = $db->createUser(['email' => $emailB, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                /** @var CgiClient $adminA */
                $adminA = ($ctx['cgi'])();
                $adminA->loginAndFollow($emailA, $pass);

                $list = $adminA->get('admin.php', ['section' => 'users', 'q' => $db->prefix()]);
                Assertions::assertContains('Được bảo vệ', $list['body']);
                foreach ($adminA->extractForms($list['body']) as $f) {
                    if (($f['fields']['action'] ?? '') === 'admin_user_toggle') {
                        Assertions::assertFalse(
                            in_array((string)($f['fields']['id'] ?? ''), [(string)$idA, (string)$idB], true),
                            'Admin accounts must not render toggle form'
                        );
                    }
                }

                $csrf = $adminA->extractCsrf($list['body']);
                foreach ([$idA, $idB] as $targetId) {
                    $res = $adminA->postForm('admin.php?section=users', [
                        'csrf' => $csrf,
                        'action' => 'admin_user_toggle',
                        'id' => (string)$targetId,
                    ]);
                    Assertions::assertHttpStatus(200, $res);
                    Assertions::assertErrorBanner($res, 'Không thể thay đổi tài khoản Admin.');
                    Assertions::assertSame(1, (int)$db->scalar('SELECT status FROM users WHERE id = ?', [$targetId]));
                }
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'USR-T2-02',
        2,
        'users',
        'Cannot demote, lock, or delete any admin or self via user_edit / admin_user_delete',
        ['PROJECT.md F7'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $emailA = $db->uniq('adminA') . '@e2e.test';
                $emailB = $db->uniq('adminB') . '@e2e.test';
                $idA = $db->createUser(['email' => $emailA, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);
                $idB = $db->createUser(['email' => $emailB, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                /** @var CgiClient $adminA */
                $adminA = ($ctx['cgi'])();
                $adminA->loginAndFollow($emailA, $pass);

                foreach ([$idA, $idB] as $targetId) {
                    $edit = $adminA->get('admin.php', ['section' => 'user_edit', 'id' => $targetId]);
                    Assertions::assertTrue(in_array($edit['status'], [200, 403, 404], true), 'Unexpected status on admin user_edit');
                    if ($edit['status'] === 200 && str_contains($edit['body'], 'admin_user_save')) {
                        $res = $adminA->submitForm($edit['body'], 'admin_user_save', [
                            'role' => 'client',
                            'status' => '0',
                        ]);
                        Assertions::assertHttpStatus(200, $res);
                        Assertions::assertErrorBanner($res);
                    } else {
                        $list = $adminA->get('admin.php', ['section' => 'users']);
                        $csrf = $adminA->extractCsrf($list['body']);
                        $res = $adminA->postForm('admin.php?section=users', [
                            'csrf' => $csrf,
                            'action' => 'admin_user_save',
                            'id' => (string)$targetId,
                            'full_name' => 'Tamper Admin',
                            'email' => $targetId === $idA ? $emailA : $emailB,
                            'role' => 'client',
                            'status' => '0',
                        ]);
                        Assertions::assertHttpStatus(200, $res);
                        Assertions::assertErrorBanner($res);
                        Assertions::assertNotContains('Thao tác quản trị không hợp lệ.', $res['body']);
                    }

                    $list = $adminA->get('admin.php', ['section' => 'users']);
                    $csrf = $adminA->extractCsrf($list['body']);
                    $delRes = $adminA->postForm('admin.php?section=users', [
                        'csrf' => $csrf,
                        'action' => 'admin_user_delete',
                        'id' => (string)$targetId,
                    ]);
                    Assertions::assertHttpStatus(200, $delRes);
                    Assertions::assertErrorBanner($delRes);
                    Assertions::assertNotContains('Thao tác quản trị không hợp lệ.', $delRes['body']);

                    $row = Assertions::assertDbRow($db->pdo(), 'SELECT role, status FROM users WHERE id = ?', [$targetId]);
                    Assertions::assertSame('admin', (string)$row['role']);
                    Assertions::assertSame(1, (int)$row['status']);
                }
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'USR-T2-03',
        2,
        'users',
        'Cannot create or promote role=admin via web admin user_edit form',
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

                $editPage = $admin->get('admin.php', ['section' => 'user_edit']);
                Assertions::assertHttpStatus(200, $editPage);
                $form = $admin->findFormByFields($editPage['body'], ['full_name', 'email', 'role', 'password']);

                $forgedEmail = $db->uniq('forged_adm') . '@e2e.test';
                $res = $admin->submitParsedForm($form, null, [
                    'full_name' => 'Forged Admin',
                    'email' => $forgedEmail,
                    'role' => 'admin',
                    'status' => '1',
                    'password' => 'StrongPass123!',
                ]);
                Assertions::assertHttpStatus(200, $res);
                Assertions::assertErrorBanner($res);
                Assertions::assertDbMissing($db->pdo(), 'SELECT id FROM users WHERE email = ?', [$forgedEmail]);
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'USR-T2-04',
        2,
        'users',
        'Guarded user delete blocked across orders, vendors, wallet_accounts & reviews',
        ['PROJECT.md F7'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                $vUid = $db->createUser(['role' => 'vendor', 'status' => 1]);
                $vid = $db->createVendor($vUid, ['status' => 'approved']);
                $cid = $db->createCategory(['status' => 1]);
                $mid = $db->createMaterial($vid);
                $pid = $db->createProduct($vid, $cid, $mid, ['status' => 'active']);

                $uOrder = $db->createUser(['role' => 'client', 'status' => 1]);
                $db->createOrder($uOrder, $vid, ['order_status' => 'pending']);

                $uWallet = $db->createUser(['role' => 'client', 'status' => 1]);
                $db->createWalletAccount($uWallet, 10000);

                $uReview = $db->createUser(['role' => 'client', 'status' => 1]);
                $db->createReview($uReview, $pid, 5, 'Nice');

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                $list = $admin->get('admin.php', ['section' => 'users']);
                $csrf = $admin->extractCsrf($list['body']);

                foreach ([$uOrder, $vUid, $uWallet, $uReview] as $uid) {
                    $res = $admin->postForm('admin.php?section=users', [
                        'csrf' => $csrf,
                        'action' => 'admin_user_delete',
                        'id' => (string)$uid,
                    ]);
                    Assertions::assertHttpStatus(200, $res);
                    Assertions::assertErrorBanner($res);
                    Assertions::assertNotContains('Thao tác quản trị không hợp lệ.', $res['body']);
                    Assertions::assertDbRow($db->pdo(), 'SELECT id FROM users WHERE id = ?', [$uid]);
                }
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'USR-T2-05',
        2,
        'users',
        'User field boundaries (dup email, bad email, password <8, full_name 1/101) & 404',
        ['PROJECT.md F7'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                $dupEmail = $db->uniq('dupuser') . '@e2e.test';
                $db->createUser(['email' => $dupEmail, 'role' => 'client', 'status' => 1]);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                Assertions::assertHttpStatus(404, $admin->get('admin.php', ['section' => 'user_detail', 'id' => 999999999]));
                Assertions::assertHttpStatus(404, $admin->get('admin.php', ['section' => 'user_edit', 'id' => 999999999]));

                $editPage = $admin->get('admin.php', ['section' => 'user_edit']);
                Assertions::assertHttpStatus(200, $editPage);
                $form = $admin->findFormByFields($editPage['body'], ['full_name', 'email', 'password']);

                $badCases = [
                    ['full_name' => 'Valid Name', 'email' => 'not-an-email', 'password' => 'StrongPass123!'],
                    ['full_name' => 'Valid Name', 'email' => $dupEmail, 'password' => 'StrongPass123!'],
                    ['full_name' => 'Valid Name', 'email' => $db->uniq('shortpw') . '@e2e.test', 'password' => '1234567'],
                    ['full_name' => 'A', 'email' => $db->uniq('shortnm') . '@e2e.test', 'password' => 'StrongPass123!'],
                    ['full_name' => str_repeat('N', 101), 'email' => $db->uniq('longnm') . '@e2e.test', 'password' => 'StrongPass123!'],
                ];

                foreach ($badCases as $idx => $bad) {
                    $res = $admin->submitParsedForm($form, null, $bad + ['role' => 'client', 'status' => '1']);
                    Assertions::assertHttpStatus(200, $res, "Bad user case {$idx}");
                    Assertions::assertErrorBanner($res);
                }
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'USR-T2-06',
        2,
        'users',
        'RBAC & CSRF guard on admin_user_* actions',
        ['ORIGINAL_REQUEST', 'PROJECT.md F7'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'Pass1234!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                $cEmail = $db->uniq('u_c') . '@e2e.test';
                $cid = $db->createUser(['email' => $cEmail, 'plain_password' => $pass, 'role' => 'client', 'status' => 1]);
                $targetId = $db->createUser(['role' => 'client', 'status' => 1]);

                /** @var CgiClient $buyer */
                $buyer = ($ctx['cgi'])();
                $home = $buyer->loginAndFollow($cEmail, $pass);
                $cCsrf = $buyer->extractCsrf($home['body']);
                $r1 = $buyer->postForm('admin.php?section=users', [
                    'csrf' => $cCsrf,
                    'action' => 'admin_user_toggle',
                    'id' => (string)$targetId,
                ]);
                Assertions::assertHttpStatus(403, $r1);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);
                $r2 = $admin->postForm('admin.php?section=users', [
                    'csrf' => 'invalid_csrf_token',
                    'action' => 'admin_user_toggle',
                    'id' => (string)$cid,
                ]);
                Assertions::assertHttpStatus(200, $r2);
                Assertions::assertErrorBanner($r2, 'Phiên xác thực không hợp lệ. Hãy tải lại trang.');
                Assertions::assertSame(1, (int)$db->scalar('SELECT status FROM users WHERE id = ?', [$targetId]));
                Assertions::assertSame(1, (int)$db->scalar('SELECT status FROM users WHERE id = ?', [$cid]));
            } finally {
                $db->cleanup();
            }
        }
    );

    // ------------------------------------------------------------------
    // Feature: orders (Tier 2)
    // ------------------------------------------------------------------

    $registry->register(
        'ORD-T2-01',
        2,
        'orders',
        'Cannot edit shipping contact once order is printing/shipping/completed',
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
                    'order_status' => 'printing',
                    'receiver_name' => 'Original Receiver',
                    'receiver_phone' => '0912345678',
                    'shipping_address' => 'Original Address 123',
                ]);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                $detail = $admin->get('admin.php', ['section' => 'order_detail', 'id' => $oid]);
                Assertions::assertHttpStatus(200, $detail);

                // Shipping edit form should not be active/present on printing orders
                foreach ($admin->extractForms($detail['body']) as $f) {
                    if (in_array('receiver_name', $f['all_field_names'], true)) {
                        Assertions::fail('Shipping edit form must be absent or disabled when order_status is printing');
                    }
                }

                // Direct POST tampering must fail cleanly
                $csrf = $admin->extractCsrf($detail['body']);
                $tamper = $admin->postForm('admin.php?section=order_detail&id=' . $oid, [
                    'csrf' => $csrf,
                    'action' => 'admin_order_update_shipping',
                    'id' => (string)$oid,
                    'receiver_name' => 'Tampered Receiver',
                    'receiver_phone' => '0999888777',
                    'shipping_address' => 'Tampered Address 999',
                ]);
                Assertions::assertHttpStatus(200, $tamper);
                Assertions::assertErrorBanner($tamper);
                $row = Assertions::assertDbRow($db->pdo(), 'SELECT receiver_name, receiver_phone, shipping_address FROM orders WHERE id = ?', [$oid]);
                Assertions::assertSame('Original Receiver', (string)$row['receiver_name']);
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'ORD-T2-02',
        2,
        'orders',
        'Shipping contact validation bounds (receiver_name 1 char, bad phone, address <10)',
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
                    'order_status' => 'pending',
                    'receiver_name' => 'Valid Initial Name',
                    'receiver_phone' => '0912345678',
                    'shipping_address' => '123 Valid Street, District 1',
                ]);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                $detail = $admin->get('admin.php', ['section' => 'order_detail', 'id' => $oid]);
                Assertions::assertHttpStatus(200, $detail);
                $form = $admin->findFormByFields($detail['body'], ['receiver_name', 'receiver_phone', 'shipping_address']);

                $badPayloads = [
                    ['receiver_name' => 'A', 'receiver_phone' => '0912345678', 'shipping_address' => '123 Valid Street, District 1'],
                    ['receiver_name' => 'Valid Name', 'receiver_phone' => 'abc', 'shipping_address' => '123 Valid Street, District 1'],
                    ['receiver_name' => 'Valid Name', 'receiver_phone' => '0912345678', 'shipping_address' => 'Short'],
                ];

                foreach ($badPayloads as $bad) {
                    $res = $admin->submitParsedForm($form, null, $bad);
                    Assertions::assertHttpStatus(200, $res);
                    Assertions::assertErrorBanner($res);
                }

                $row = Assertions::assertDbRow($db->pdo(), 'SELECT receiver_name, receiver_phone, shipping_address FROM orders WHERE id = ?', [$oid]);
                Assertions::assertSame('Valid Initial Name', (string)$row['receiver_name']);
                Assertions::assertSame('0912345678', (string)$row['receiver_phone']);
                Assertions::assertSame('123 Valid Street, District 1', (string)$row['shipping_address']);
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'ORD-T2-03',
        2,
        'orders',
        'Banking order blocked without confirmed payment & stage skipping rejected',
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

                $bankOid = $db->createOrder($buyerId, $vid, ['payment_method' => 'banking', 'order_status' => 'pending']);
                $db->createOrderPayment($bankOid, ['status' => 'unpaid']);
                $codOid = $db->createOrder($buyerId, $vid, ['payment_method' => 'cod', 'order_status' => 'pending']);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                $helperFindStatusForm = static function (string $html) use ($admin): array {
                    foreach ($admin->extractForms($html) as $f) {
                        $act = (string)($f['fields']['action'] ?? '');
                        $hasStatus = in_array('next_status', $f['all_field_names'], true)
                            || in_array('order_status', $f['all_field_names'], true)
                            || in_array('status', $f['all_field_names'], true);
                        if (str_contains($act, 'status') || ($hasStatus && !in_array('receiver_name', $f['all_field_names'], true))) {
                            return $f;
                        }
                    }
                    Assertions::fail('Could not find status form on order_detail');
                };

                // 1. Unconfirmed banking order -> printing blocked
                $dBank = $admin->get('admin.php', ['section' => 'order_detail', 'id' => $bankOid]);
                Assertions::assertHttpStatus(200, $dBank);
                $fBank = $helperFindStatusForm($dBank['body']);
                $sKey1 = in_array('next_status', $fBank['all_field_names'], true) ? 'next_status' : (in_array('order_status', $fBank['all_field_names'], true) ? 'order_status' : 'status');
                $rBank = $admin->submitParsedForm($fBank, null, [$sKey1 => 'printing']);
                Assertions::assertHttpStatus(200, $rBank);
                Assertions::assertErrorBanner($rBank, 'Đơn QR DEMO chưa được xác nhận.');
                Assertions::assertSame('pending', $db->scalar('SELECT order_status FROM orders WHERE id = ?', [$bankOid]));

                // 2. Skip COD pending -> completed blocked
                $dCod = $admin->get('admin.php', ['section' => 'order_detail', 'id' => $codOid]);
                Assertions::assertHttpStatus(200, $dCod);
                $fCod = $helperFindStatusForm($dCod['body']);
                $sKey2 = in_array('next_status', $fCod['all_field_names'], true) ? 'next_status' : (in_array('order_status', $fCod['all_field_names'], true) ? 'order_status' : 'status');
                $rCod = $admin->submitParsedForm($fCod, null, [$sKey2 => 'completed']);
                Assertions::assertHttpStatus(200, $rCod);
                Assertions::assertErrorBanner($rCod);
                Assertions::assertSame('pending', $db->scalar('SELECT order_status FROM orders WHERE id = ?', [$codOid]));
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'ORD-T2-04',
        2,
        'orders',
        'Double-cancel prevention & blocking cancel of completed order',
        ['PROJECT.md F8'],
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
                $cid = $db->createCategory(['status' => 1]);
                $mid = $db->createMaterial($vid);
                $pid = $db->createProduct($vid, $cid, $mid, ['stock' => 3]);

                $oidA = $db->createOrder($buyerId, $vid, ['payment_method' => 'wallet', 'order_status' => 'pending', 'total_amount' => 120000]);
                $db->createOrderItem($oidA, $pid, ['quantity' => 2, 'unit_price' => 60000]);
                $db->createWalletTransaction($buyerId, 'debit', 120000, 50000, 'order_payment', 'orders', $oidA);

                $oidB = $db->createOrder($buyerId, $vid, ['payment_method' => 'cod', 'order_status' => 'completed', 'completed_at' => date('Y-m-d H:i:s')]);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                // Cancel A once
                $dA = $admin->get('admin.php', ['section' => 'order_detail', 'id' => $oidA]);
                Assertions::assertHttpStatus(200, $dA);
                $cancelFormA = null;
                foreach ($admin->extractForms($dA['body']) as $f) {
                    $act = (string)($f['fields']['action'] ?? '');
                    if (str_contains($act, 'cancel')) {
                        $cancelFormA = $f;
                        break;
                    }
                    foreach ($f['buttons'] as $b) {
                        if ($b['name'] === 'action' && str_contains($b['value'], 'cancel')) {
                            $cancelFormA = $f;
                            $cancelFormA['fields']['action'] = $b['value'];
                            break 2;
                        }
                    }
                }
                Assertions::assertTrue($cancelFormA !== null, 'Expected cancel form on pending order_detail');
                $cancelAction = (string)($cancelFormA['fields']['action'] ?? 'admin_order_cancel');
                $post1 = $admin->submitParsedForm($cancelFormA);
                Assertions::assertRedirectTo('order_detail', $post1);

                // Repeat cancel POST for A -> rejected, wallet credited once, stock restored once
                $post2 = $admin->submitParsedForm($cancelFormA);
                Assertions::assertHttpStatus(200, $post2);
                Assertions::assertErrorBanner($post2);
                Assertions::assertSame(1, (int)$db->scalar("SELECT COUNT(*) FROM wallet_transactions WHERE user_id = ? AND type = 'order_refund' AND reference_id = ?", [$buyerId, $oidA]));
                Assertions::assertSame(170000, (int)$db->scalar('SELECT balance FROM wallet_accounts WHERE user_id = ?', [$buyerId]));
                Assertions::assertSame(5, (int)$db->scalar('SELECT stock FROM products WHERE id = ?', [$pid]));

                // Attempt cancel B (completed)
                $dB = $admin->get('admin.php', ['section' => 'order_detail', 'id' => $oidB]);
                Assertions::assertHttpStatus(200, $dB);
                $csrfB = $admin->extractCsrf($dB['body']);
                $postB = $admin->postForm('admin.php?section=order_detail&id=' . $oidB, [
                    'csrf' => $csrfB,
                    'action' => $cancelAction,
                    'id' => (string)$oidB,
                ]);
                Assertions::assertHttpStatus(200, $postB);
                Assertions::assertErrorBanner($postB);
                Assertions::assertSame('completed', $db->scalar('SELECT order_status FROM orders WHERE id = ?', [$oidB]));
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'ORD-T2-05',
        2,
        'orders',
        'Orders never allow delete action & missing order_detail returns 404',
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
                $oid = $db->createOrder($buyerId, $vid, ['order_status' => 'pending']);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                $validDetail = $admin->get('admin.php', ['section' => 'order_detail', 'id' => $oid]);
                Assertions::assertHttpStatus(200, $validDetail, 'Expected 200 on valid seeded order_detail');
                Assertions::assertHttpStatus(404, $admin->get('admin.php', ['section' => 'order_detail', 'id' => 999999999]));

                $list = $admin->get('admin.php', ['section' => 'orders']);
                $csrf = $admin->extractCsrf($list['body']);
                $delRes = $admin->postForm('admin.php?section=orders', [
                    'csrf' => $csrf,
                    'action' => 'admin_order_delete',
                    'id' => (string)$oid,
                ]);
                Assertions::assertHttpStatus(200, $delRes);
                Assertions::assertErrorBanner($delRes);
                Assertions::assertDbRow($db->pdo(), 'SELECT id FROM orders WHERE id = ?', [$oid]);
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'ORD-T2-06',
        2,
        'orders',
        'RBAC & CSRF protection on admin order actions',
        ['ORIGINAL_REQUEST', 'PROJECT.md F8'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'Pass1234!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                $cEmail = $db->uniq('oc') . '@e2e.test';
                $vEmail = $db->uniq('ov') . '@e2e.test';
                $buyerId = $db->createUser(['email' => $cEmail, 'plain_password' => $pass, 'role' => 'client', 'status' => 1]);
                $vUid = $db->createUser(['email' => $vEmail, 'plain_password' => $pass, 'role' => 'vendor', 'status' => 1]);
                $vid = $db->createVendor($vUid, ['status' => 'approved']);
                $oid = $db->createOrder($buyerId, $vid, ['order_status' => 'pending']);

                foreach ([$cEmail, $vEmail] as $uEmail) {
                    /** @var CgiClient $cli */
                    $cli = ($ctx['cgi'])();
                    $home = $cli->loginAndFollow($uEmail, $pass);
                    $csrf = $cli->extractCsrf($home['body']);
                    $r = $cli->postForm('admin.php?section=orders', [
                        'csrf' => $csrf,
                        'action' => 'admin_order_cancel',
                        'id' => (string)$oid,
                    ]);
                    Assertions::assertHttpStatus(403, $r);
                }

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);
                $badCsrf = $admin->postForm('admin.php?section=orders', [
                    'csrf' => 'bad_csrf',
                    'action' => 'admin_order_status',
                    'id' => (string)$oid,
                    'next_status' => 'printing',
                ]);
                Assertions::assertHttpStatus(200, $badCsrf);
                Assertions::assertErrorBanner($badCsrf, 'Phiên xác thực không hợp lệ. Hãy tải lại trang.');
                Assertions::assertSame('pending', $db->scalar('SELECT order_status FROM orders WHERE id = ?', [$oid]));
            } finally {
                $db->cleanup();
            }
        }
    );
};
