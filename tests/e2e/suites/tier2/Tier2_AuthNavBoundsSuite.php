<?php
declare(strict_types=1);

return static function (TestRegistry $registry): void {
    // ------------------------------------------------------------------
    // Feature: auth (Tier 2)
    // ------------------------------------------------------------------

    $registry->register(
        'AUTH-T2-01',
        2,
        'auth',
        'RBAC blocks client and vendor from admin portal & admin_api.php',
        ['ORIGINAL_REQUEST', 'PROJECT.md'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'RolePass123!';
                $cEmail = $db->uniq('client') . '@e2e.test';
                $vEmail = $db->uniq('vendor') . '@e2e.test';
                $db->createUser(['email' => $cEmail, 'plain_password' => $pass, 'role' => 'client', 'status' => 1]);
                $vUid = $db->createUser(['email' => $vEmail, 'plain_password' => $pass, 'role' => 'vendor', 'status' => 1]);
                $db->createVendor($vUid, ['status' => 'approved']);

                foreach ([$cEmail, $vEmail] as $uEmail) {
                    /** @var CgiClient $cli */
                    $cli = ($ctx['cgi'])();
                    $cli->loginAndFollow($uEmail, $pass);

                    foreach (['admin.php?section=dashboard', 'admin.php?section=users'] as $uri) {
                        $res = $cli->get($uri);
                        Assertions::assertHttpStatus(403, $res, "{$uEmail} GET {$uri}");
                        Assertions::assertContains('403: Bạn không có quyền truy cập chức năng này.', $res['body']);
                    }

                    $apiRes = $cli->get('admin_api.php');
                    Assertions::assertHttpStatus(403, $apiRes, "{$uEmail} GET admin_api.php");
                    $json = $cli->parseJson($apiRes);
                    Assertions::assertSame('Không có quyền quản trị', Assertions::assertJsonKey($json, 'error'));
                }
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'AUTH-T2-02',
        2,
        'auth',
        'Wrong password, unknown email & locked (status=0) admin login rejected',
        ['ORIGINAL_REQUEST', 'PROJECT.md'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $activeEmail = $db->uniq('actadm') . '@e2e.test';
                $lockedEmail = $db->uniq('lckadm') . '@e2e.test';
                $db->createUser(['email' => $activeEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);
                $db->createUser(['email' => $lockedEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 0]);

                $cases = [
                    [$activeEmail, 'WrongPassword999!'],
                    [$db->uniq('missing') . '@e2e.test', $pass],
                    [$lockedEmail, $pass],
                ];

                foreach ($cases as [$email, $pw]) {
                    /** @var CgiClient $cli */
                    $cli = ($ctx['cgi'])();
                    $res = $cli->login($email, $pw);
                    Assertions::assertHttpStatus(200, $res);
                    Assertions::assertErrorBanner($res, 'Email hoặc mật khẩu không chính xác.');
                    Assertions::assertRedirectTo('index.php?page=login', $cli->get('admin.php', ['section' => 'dashboard']));
                }
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'AUTH-T2-03',
        2,
        'auth',
        'Login rate limiter locks out after 10 failures within 300s',
        ['ORIGINAL_REQUEST', 'PROJECT.md'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $email = $db->uniq('rateadm') . '@e2e.test';
                $db->createUser(['email' => $email, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                /** @var CgiClient $cli */
                $cli = ($ctx['cgi'])();
                for ($i = 1; $i <= 10; $i++) {
                    $fail = $cli->login($email, 'BadPass' . $i);
                    Assertions::assertHttpStatus(200, $fail, "Attempt {$i}");
                    Assertions::assertErrorBanner($fail, 'Email hoặc mật khẩu không chính xác.');
                }

                // 11th attempt even with CORRECT password must be rate-limited
                $locked = $cli->login($email, $pass);
                Assertions::assertHttpStatus(200, $locked);
                Assertions::assertErrorBanner($locked, 'Quá nhiều lần đăng nhập sai. Hãy thử lại sau 5 phút.');
                Assertions::assertRedirectTo('index.php?page=login', $cli->get('admin.php', ['section' => 'dashboard']));
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'AUTH-T2-04',
        2,
        'auth',
        'Live session invalidation when admin account is locked (status=0)',
        ['ORIGINAL_REQUEST', 'PROJECT.md'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $email = $db->uniq('liveadm') . '@e2e.test';
                $uid = $db->createUser(['email' => $email, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                /** @var CgiClient $cli */
                $cli = ($ctx['cgi'])();
                $cli->loginAndFollow($email, $pass);
                Assertions::assertHttpStatus(200, $cli->get('admin.php', ['section' => 'dashboard']));

                // Lock account in DB mid-session
                $db->exec('UPDATE users SET status = 0 WHERE id = ?', [$uid]);
                $kicked = $cli->get('admin.php', ['section' => 'products']);
                Assertions::assertRedirectTo('index.php?page=login', $kicked);

                // Re-enabling status=1 still requires fresh authentication
                $db->exec('UPDATE users SET status = 1 WHERE id = ?', [$uid]);
                $stillOut = $cli->get('admin.php', ['section' => 'dashboard']);
                Assertions::assertRedirectTo('index.php?page=login', $stillOut);
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'AUTH-T2-05',
        2,
        'auth',
        'CSRF tampering (missing, wrong value, wrong field name _csrf) rejected',
        ['ORIGINAL_REQUEST', 'PROJECT.md'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $email = $db->uniq('csrfadm') . '@e2e.test';
                $db->createUser(['email' => $email, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($email, $pass);
                $catPage = $admin->get('admin.php', ['section' => 'categories']);
                $validCsrf = $admin->extractCsrf($catPage['body'], 'admin_category_save');

                $slugA = $db->slug('csrf-miss');
                $r1 = $admin->postForm('admin.php?section=categories', [
                    'action' => 'admin_category_save',
                    'id' => '0',
                    'name' => $db->uniq('CsrfMiss'),
                    'slug' => $slugA,
                ]);
                Assertions::assertHttpStatus(200, $r1);
                Assertions::assertErrorBanner($r1, 'Phiên xác thực không hợp lệ. Hãy tải lại trang.');
                Assertions::assertDbMissing($db->pdo(), 'SELECT id FROM categories WHERE slug = ?', [$slugA]);

                $slugB = $db->slug('csrf-bad');
                $r2 = $admin->postForm('admin.php?section=categories', [
                    'csrf' => str_repeat('a', 64),
                    'action' => 'admin_category_save',
                    'id' => '0',
                    'name' => $db->uniq('CsrfBad'),
                    'slug' => $slugB,
                ]);
                Assertions::assertHttpStatus(200, $r2);
                Assertions::assertErrorBanner($r2, 'Phiên xác thực không hợp lệ. Hãy tải lại trang.');
                Assertions::assertDbMissing($db->pdo(), 'SELECT id FROM categories WHERE slug = ?', [$slugB]);

                $slugC = $db->slug('csrf-wrongname');
                $r3 = $admin->postForm('admin.php?section=categories', [
                    '_csrf' => $validCsrf,
                    'action' => 'admin_category_save',
                    'id' => '0',
                    'name' => $db->uniq('CsrfName'),
                    'slug' => $slugC,
                ]);
                Assertions::assertHttpStatus(200, $r3);
                Assertions::assertErrorBanner($r3, 'Phiên xác thực không hợp lệ. Hãy tải lại trang.');
                Assertions::assertDbMissing($db->pdo(), 'SELECT id FROM categories WHERE slug = ?', [$slugC]);
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'AUTH-T2-06',
        2,
        'auth',
        'Non-admin CSRF-valid POST privilege escalation to admin actions blocked (403)',
        ['ORIGINAL_REQUEST', 'PROJECT.md'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'RolePass123!';
                $cEmail = $db->uniq('esc_c') . '@e2e.test';
                $vEmail = $db->uniq('esc_v') . '@e2e.test';
                $targetUid = $db->createUser(['email' => $cEmail, 'plain_password' => $pass, 'role' => 'client', 'status' => 1]);
                $vUid = $db->createUser(['email' => $vEmail, 'plain_password' => $pass, 'role' => 'vendor', 'status' => 1]);
                $db->createVendor($vUid, ['status' => 'approved']);

                /** @var CgiClient $buyer */
                $buyer = ($ctx['cgi'])();
                $homeC = $buyer->loginAndFollow($cEmail, $pass);
                $csrfC = $buyer->extractCsrf($homeC['body']);
                $forgedSlug = $db->slug('forged-cat');
                $resC = $buyer->postForm('admin.php?section=categories', [
                    'csrf' => $csrfC,
                    'action' => 'admin_category_save',
                    'id' => '0',
                    'name' => $db->uniq('ForgedCat'),
                    'slug' => $forgedSlug,
                ]);
                Assertions::assertHttpStatus(403, $resC);
                Assertions::assertContains('403: Bạn không có quyền truy cập chức năng này.', $resC['body']);
                Assertions::assertDbMissing($db->pdo(), 'SELECT id FROM categories WHERE slug = ?', [$forgedSlug]);

                /** @var CgiClient $vendor */
                $vendor = ($ctx['cgi'])();
                $homeV = $vendor->loginAndFollow($vEmail, $pass);
                $csrfV = $vendor->extractCsrf($homeV['body']);
                $resV = $vendor->postForm('index.php?page=home', [
                    'csrf' => $csrfV,
                    'action' => 'admin_user_toggle',
                    'id' => (string)$targetUid,
                ]);
                Assertions::assertHttpStatus(403, $resV);
                Assertions::assertSame(1, (int)$db->scalar('SELECT status FROM users WHERE id = ?', [$targetUid]));
            } finally {
                $db->cleanup();
            }
        }
    );

    // ------------------------------------------------------------------
    // Feature: nav (Tier 2)
    // ------------------------------------------------------------------

    $registry->register(
        'NAV-T2-01',
        2,
        'nav',
        'Unknown admin ?section= and unknown ?page= return HTTP 404',
        ['PROJECT.md F1'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $email = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $email, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($email, $pass);

                $r1 = $admin->get('admin.php', ['section' => 'nonexistent_xyz']);
                Assertions::assertHttpStatus(404, $r1);
                Assertions::assertContains('Không tìm thấy trang quản trị.', $r1['body']);

                $r2 = $admin->get('index.php', ['page' => 'nonexistent_xyz']);
                Assertions::assertHttpStatus(404, $r2);
                Assertions::assertContains('Không tìm thấy trang.', $r2['body']);
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'NAV-T2-02',
        2,
        'nav',
        'admin_api.php enforces GET-only (405) and admin-only (403)',
        ['PROJECT.md F1/F10'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $email = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $email, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                /** @var CgiClient $anon */
                $anon = ($ctx['cgi'])();
                $anonRes = $anon->get('admin_api.php');
                Assertions::assertHttpStatus(403, $anonRes);
                $anonJson = $anon->parseJson($anonRes);
                Assertions::assertSame('Không có quyền quản trị', Assertions::assertJsonKey($anonJson, 'error'));

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($email, $pass);
                foreach (['POST', 'PUT', 'DELETE'] as $method) {
                    $res = $admin->request($method, 'admin_api.php', ['x' => '1']);
                    Assertions::assertHttpStatus(405, $res, "admin_api.php {$method}");
                    Assertions::assertContains('GET', implode(' ', $res['headers']['allow'] ?? []));
                    $json = $admin->parseJson($res);
                    Assertions::assertSame('Chỉ cho phép GET', Assertions::assertJsonKey($json, 'error'));
                }
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'NAV-T2-03',
        2,
        'nav',
        'Analytics invalid calendar date & inverted range render error / fragment 400',
        ['PROJECT.md F10'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $email = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $email, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($email, $pass);

                $badDate = $admin->get('admin.php', ['section' => 'analytics', 'from' => '2026-02-30']);
                Assertions::assertHttpStatus(200, $badDate);
                Assertions::assertErrorBanner($badDate, 'không hợp lệ.');

                $invRange = $admin->get('admin.php', [
                    'section' => 'analytics',
                    'from' => '2026-12-01',
                    'to' => '2026-11-01',
                ]);
                Assertions::assertHttpStatus(200, $invRange);
                Assertions::assertErrorBanner($invRange, 'Ngày bắt đầu phải trước hoặc trùng ngày kết thúc.');

                $fragBad = $admin->get('admin.php', [
                    'section' => 'analytics',
                    'from' => '2026-02-30',
                    'fragment' => 'shop-rankings',
                ]);
                Assertions::assertHttpStatus(400, $fragBad);

                $fragInv = $admin->get('admin.php', [
                    'section' => 'analytics',
                    'from' => '2026-12-01',
                    'to' => '2026-11-01',
                    'fragment' => 'shop-rankings',
                ]);
                Assertions::assertHttpStatus(400, $fragInv);
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'NAV-T2-04',
        2,
        'nav',
        'Pagination out-of-range & non-numeric param clamps cleanly without SQL errors',
        ['PROJECT.md F2'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $email = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $email, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);
                $vUid = $db->createUser(['role' => 'vendor', 'status' => 1]);
                $vid = $db->createVendor($vUid, ['status' => 'approved']);
                $cid = $db->createCategory(['status' => 1]);
                $mid = $db->createMaterial($vid);
                $tag = $db->prefix() . 'clamp_';
                for ($i = 1; $i <= 26; $i++) {
                    $db->createProduct($vid, $cid, $mid, ['name' => sprintf('%s%02d', $tag, $i)]);
                }

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($email, $pass);

                $p1 = $admin->get('admin.php', ['section' => 'products', 'q' => $tag]);
                Assertions::assertHttpStatus(200, $p1);
                Assertions::assertContains('Trang 1 / 2', $p1['body']);
                ['param' => $pgParam] = $admin->resolvePaginationPage2($p1['body'], 'NAV-T2-04');

                foreach (['0', '-5', 'abc'] as $pVal) {
                    $res = $admin->get('admin.php', ['section' => 'products', 'q' => $tag, $pgParam => $pVal]);
                    Assertions::assertHttpStatus(200, $res, "{$pgParam}={$pVal}");
                    Assertions::assertContains('Trang 1 / 2', $res['body']);
                    Assertions::assertNotContains('Warning', $res['stderr']);
                    Assertions::assertNotContains('SQLSTATE', $res['stderr']);
                    Assertions::assertNotContains('Fatal error', $res['body']);
                }

                $maxRes = $admin->get('admin.php', ['section' => 'products', 'q' => $tag, $pgParam => '999999']);
                Assertions::assertHttpStatus(200, $maxRes, "{$pgParam}=999999");
                Assertions::assertContains('Trang 2 / 2', $maxRes['body']);
                Assertions::assertSame(1, substr_count($maxRes['body'], 'data-admin-row'));
                Assertions::assertNotContains('Warning', $maxRes['stderr']);
                Assertions::assertNotContains('SQLSTATE', $maxRes['stderr']);
                Assertions::assertNotContains('Fatal error', $maxRes['body']);
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'NAV-T2-05',
        2,
        'nav',
        'Search ?q= escapes SQL LIKE wildcards (%, _) and HTML/XSS payloads',
        ['PROJECT.md F2'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $email = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $email, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);
                $vUid = $db->createUser(['role' => 'vendor', 'status' => 1]);
                $vid = $db->createVendor($vUid, ['status' => 'approved']);
                $cid = $db->createCategory(['status' => 1]);
                $mid = $db->createMaterial($vid);
                $normalName = $db->uniq('NormalLikeTest');
                $db->createProduct($vid, $cid, $mid, ['name' => $normalName]);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($email, $pass);

                $wildRes = $admin->get('admin.php', ['section' => 'products', 'q' => '%']);
                Assertions::assertHttpStatus(200, $wildRes);
                Assertions::assertNotContains($normalName, $wildRes['body'], '% must be escaped by admin_like_escape()');

                $xssPayload = "%_'<script>alert(1)</script>";
                $xssRes = $admin->get('admin.php', ['section' => 'products', 'q' => $xssPayload]);
                Assertions::assertHttpStatus(200, $xssRes);
                Assertions::assertNotContains('<script>alert(1)</script>', $xssRes['body'], 'Raw <script> must be escaped');
            } finally {
                $db->cleanup();
            }
        }
    );
};
