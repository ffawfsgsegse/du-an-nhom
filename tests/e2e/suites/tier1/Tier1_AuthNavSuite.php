<?php
declare(strict_types=1);

return static function (TestRegistry $registry): void {
    // ------------------------------------------------------------------
    // Feature: auth (Tier 1)
    // ------------------------------------------------------------------

    $registry->register(
        'AUTH-T1-01',
        1,
        'auth',
        'Admin login succeeds & rotates session ID',
        ['ORIGINAL_REQUEST', 'PROJECT.md'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $email = $db->uniq('admin') . '@e2e.test';
                $fullName = 'Admin ' . $db->uniq('name');
                $db->createUser([
                    'full_name' => $fullName,
                    'email' => $email,
                    'plain_password' => $pass,
                    'role' => 'admin',
                    'status' => 1,
                ]);

                /** @var CgiClient $client */
                $client = ($ctx['cgi'])();
                $loginPage = $client->get('index.php', ['page' => 'login']);
                Assertions::assertHttpStatus(200, $loginPage);
                $initialSid = $client->cookie('PHPSESSID');
                Assertions::assertTrue(is_string($initialSid) && $initialSid !== '', 'Expected initial PHPSESSID cookie on login GET');

                $post = $client->submitForm($loginPage['body'], 'login', [
                    'email' => $email,
                    'password' => $pass,
                ]);
                Assertions::assertRedirectTo('admin.php?section=dashboard', $post);
                $newSid = $client->cookie('PHPSESSID');
                Assertions::assertTrue(is_string($newSid) && $newSid !== '', 'Expected PHPSESSID after login');
                Assertions::assertTrue($newSid !== $initialSid, 'Expected session_regenerate_id(true) to rotate PHPSESSID');

                $dash = $client->followRedirects($post);
                Assertions::assertHttpStatus(200, $dash);
                Assertions::assertFlashSuccess($dash, "Đăng nhập thành công, chào {$fullName}!");
                Assertions::assertContains($fullName, $dash['body']);
                Assertions::assertContains('Quản trị viên', $dash['body']);
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'AUTH-T1-02',
        1,
        'auth',
        'Admin logout terminates session & clears access',
        ['ORIGINAL_REQUEST', 'PROJECT.md'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $email = $db->uniq('admin') . '@e2e.test';
                $db->createUser([
                    'email' => $email,
                    'plain_password' => $pass,
                    'role' => 'admin',
                    'status' => 1,
                ]);

                /** @var CgiClient $client */
                $client = ($ctx['cgi'])();
                $client->loginAndFollow($email, $pass);
                $sidBeforeLogout = $client->cookie('PHPSESSID');

                $dash = $client->get('admin.php', ['section' => 'dashboard']);
                Assertions::assertHttpStatus(200, $dash);
                $logoutRes = $client->submitForm($dash['body'], 'logout');
                Assertions::assertRedirectTo('index.php?page=home', $logoutRes);
                $sidAfterLogout = $client->cookie('PHPSESSID');
                Assertions::assertTrue($sidAfterLogout !== $sidBeforeLogout, 'Expected PHPSESSID rotation on logout');

                $home = $client->followRedirects($logoutRes);
                Assertions::assertHttpStatus(200, $home);
                Assertions::assertFlashSuccess($home, 'Đã đăng xuất.');

                $blocked = $client->get('admin.php', ['section' => 'dashboard']);
                Assertions::assertRedirectTo('index.php?page=login', $blocked);
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'AUTH-T1-03',
        1,
        'auth',
        'Unauthenticated admin route redirects to login',
        ['ORIGINAL_REQUEST', 'PROJECT.md'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                /** @var CgiClient $anon */
                $anon = ($ctx['cgi'])();
                foreach ([
                    'admin.php?section=dashboard',
                    'admin.php?section=users',
                    'index.php?page=admin_products',
                ] as $uri) {
                    $anon->resetSession();
                    $res = $anon->get($uri);
                    Assertions::assertRedirectTo('index.php?page=login', $res, "Unauth GET {$uri}");
                    $loginPage = $anon->followRedirects($res);
                    Assertions::assertHttpStatus(200, $loginPage);
                    Assertions::assertErrorBanner($loginPage, 'Bạn cần đăng nhập trước.');
                }
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'AUTH-T1-04',
        1,
        'auth',
        'Role-based login landing redirects for vendor and client',
        ['ORIGINAL_REQUEST', 'PROJECT.md'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'RolePass123!';
                $vendorEmail = $db->uniq('v') . '@e2e.test';
                $clientEmail = $db->uniq('c') . '@e2e.test';
                $vUid = $db->createUser(['email' => $vendorEmail, 'plain_password' => $pass, 'role' => 'vendor', 'status' => 1]);
                $db->createVendor($vUid, ['status' => 'approved']);
                $db->createUser(['email' => $clientEmail, 'plain_password' => $pass, 'role' => 'client', 'status' => 1]);

                /** @var CgiClient $vendorCli */
                $vendorCli = ($ctx['cgi'])();
                $vRes = $vendorCli->login($vendorEmail, $pass);
                Assertions::assertRedirectTo('index.php?page=vendor_dashboard', $vRes);

                /** @var CgiClient $buyerCli */
                $buyerCli = ($ctx['cgi'])();
                $cRes = $buyerCli->login($clientEmail, $pass);
                Assertions::assertRedirectTo('index.php?page=home', $cRes);
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'AUTH-T1-05',
        1,
        'auth',
        'Authenticated session persists across admin pages',
        ['ORIGINAL_REQUEST', 'PROJECT.md'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $email = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $email, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                /** @var CgiClient $client */
                $client = ($ctx['cgi'])();
                $client->loginAndFollow($email, $pass);
                $sid = $client->cookie('PHPSESSID');
                Assertions::assertTrue(is_string($sid) && $sid !== '', 'Expected active PHPSESSID');

                foreach (['dashboard', 'products', 'categories', 'orders'] as $section) {
                    $res = $client->get('admin.php', ['section' => $section]);
                    Assertions::assertHttpStatus(200, $res, "Admin section={$section}");
                    Assertions::assertSame($sid, $client->cookie('PHPSESSID'), "PHPSESSID changed unexpectedly on {$section}");
                    Assertions::assertContains('class="admin-sidebar"', $res['body']);
                }
            } finally {
                $db->cleanup();
            }
        }
    );

    // ------------------------------------------------------------------
    // Feature: nav (Tier 1)
    // ------------------------------------------------------------------

    $registry->register(
        'NAV-T1-01',
        1,
        'nav',
        'All sidebar workspace & ops routes render HTTP 200 with aria-current',
        ['PROJECT.md F1/F2/F3/F10'],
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

                $sections = [
                    'dashboard' => ['heading' => 'Tổng quan', 'parent' => 'dashboard'],
                    'products' => ['heading' => 'Quản lý sản phẩm', 'parent' => 'products'],
                    'product_edit' => ['heading' => 'sản phẩm', 'parent' => 'products'],
                    'categories' => ['heading' => 'Danh mục sản phẩm', 'parent' => 'categories'],
                    'vendors' => ['heading' => 'Quản lý gian hàng', 'parent' => 'vendors'],
                    'users' => ['heading' => 'Quản lý người dùng', 'parent' => 'users'],
                    'orders' => ['heading' => 'Toàn bộ đơn hàng', 'parent' => 'orders'],
                    'analytics' => ['heading' => 'Thống kê doanh thu', 'parent' => 'analytics'],
                    'payouts' => ['heading' => 'Đối soát và chi trả gian hàng', 'parent' => 'payouts'],
                    'wallet_withdrawals' => ['heading' => 'Chi trả rút ví khách hàng', 'parent' => 'wallet_withdrawals'],
                ];

                foreach ($sections as $sec => $meta) {
                    $res = $admin->get('admin.php', ['section' => $sec]);
                    Assertions::assertHttpStatus(200, $res, "GET admin.php?section={$sec}");
                    Assertions::assertContains('<html lang="vi">', $res['body']);
                    Assertions::assertContains($meta['heading'], $res['body']);
                    Assertions::assertMatchesRegex(
                        '/<a[^>]*href="[^"]*section=' . preg_quote($meta['parent'], '/') . '(?:&|")[^>]*aria-current="page"/u',
                        $res['body'],
                        "Expected aria-current=page on sidebar parent '{$meta['parent']}' for section={$sec}"
                    );
                }
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'NAV-T1-02',
        1,
        'nav',
        'admin_api.php returns valid JSON payload & security headers matching DB counts',
        ['PROJECT.md F1/F10'],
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

                $res = $admin->get('admin_api.php');
                Assertions::assertHttpStatus(200, $res);
                Assertions::assertContains('application/json', implode(' ', $res['headers']['content-type'] ?? []));
                Assertions::assertContains('no-store', implode(' ', $res['headers']['cache-control'] ?? []));
                Assertions::assertContains('nosniff', implode(' ', $res['headers']['x-content-type-options'] ?? []));

                $json = $admin->parseJson($res);
                Assertions::assertJsonHasKeys($json, [
                    'stats',
                    'sales_insights',
                    'series',
                    'order_statuses',
                    'status_labels',
                    'recent_orders',
                ]);
                $stats = Assertions::assertJsonKey($json, 'stats');
                Assertions::assertTrue(is_array($stats), 'stats must be an object');
                Assertions::assertSame((int)$db->scalar('SELECT COUNT(*) FROM users'), (int)$stats['users'], 'stats.users mismatch');
                Assertions::assertSame((int)$db->scalar('SELECT COUNT(*) FROM products WHERE deleted_at IS NULL'), (int)$stats['products'], 'stats.products mismatch');
                Assertions::assertSame((int)$db->scalar('SELECT COUNT(*) FROM orders'), (int)$stats['orders'], 'stats.orders mismatch');
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'NAV-T1-03',
        1,
        'nav',
        'Sidebar pending badges & notification bell reflect exact pending counts and priority',
        ['PROJECT.md F1/F10'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                $vUid = $db->createUser(['role' => 'client', 'status' => 1]);
                $pendingVendorId = $db->createVendor($vUid, ['status' => 'pending']);

                $approvedOwner = $db->createUser(['role' => 'vendor', 'status' => 1]);
                $approvedVendorId = $db->createVendor($approvedOwner, ['status' => 'approved']);
                $catId = $db->createCategory(['status' => 1]);
                $matId = $db->createMaterial($approvedVendorId);
                $pendingProductId = $db->createProduct($approvedVendorId, $catId, $matId, ['status' => 'pending']);

                $db->createVendorPayout($approvedVendorId, 50000, ['status' => 'pending']);

                $wUid = $db->createUser(['role' => 'client', 'status' => 1]);
                $db->createWalletAccount($wUid, 50000);
                $db->createWalletWithdrawal($wUid, 40000, ['status' => 'pending']);

                $cntVendors = (int)$db->scalar("SELECT COUNT(*) FROM vendors WHERE status='pending'");
                $cntProducts = (int)$db->scalar("SELECT COUNT(*) FROM products WHERE status='pending' AND deleted_at IS NULL");
                $cntPayouts = (int)$db->scalar("SELECT COUNT(*) FROM vendor_payouts WHERE status IN ('pending','processing')");
                $cntWithdrawals = (int)$db->scalar("SELECT COUNT(*) FROM wallet_withdrawals WHERE status IN ('pending','processing')");

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                $dash = $admin->get('admin.php', ['section' => 'dashboard']);
                Assertions::assertHttpStatus(200, $dash);
                Assertions::assertMatchesRegex(
                    '/href="admin\.php\?section=vendors"[^>]*>(?:(?!<\/a>).)*?<span class="admin-nav-count">' . $cntVendors . '<\/span>/s',
                    $dash['body']
                );
                Assertions::assertMatchesRegex(
                    '/href="admin\.php\?section=products"[^>]*>(?:(?!<\/a>).)*?<span class="admin-nav-count">' . $cntProducts . '<\/span>/s',
                    $dash['body']
                );
                Assertions::assertMatchesRegex(
                    '/href="admin\.php\?section=payouts"[^>]*>(?:(?!<\/a>).)*?<span class="admin-nav-count">' . $cntPayouts . '<\/span>/s',
                    $dash['body']
                );
                Assertions::assertMatchesRegex(
                    '/href="admin\.php\?section=wallet_withdrawals"[^>]*>(?:(?!<\/a>).)*?<span class="admin-nav-count">' . $cntWithdrawals . '<\/span>/s',
                    $dash['body']
                );
                // Vendors pending > 0 => bell prioritizes section=vendors
                Assertions::assertMatchesRegex('/<a class="admin-top-quick" href="admin\.php\?section=vendors"/', $dash['body']);

                // Approve our pending vendor -> vendor count drops by 1
                $vList = $admin->get('admin.php', ['section' => 'vendors', 'q' => $db->prefix()]);
                $admin->submitForm($vList['body'], 'admin_vendor_review', [], [], false, [
                    'id' => (string)$pendingVendorId,
                    'status' => 'approved',
                ]);
                $afterVendor = $admin->get('admin.php', ['section' => 'dashboard']);
                $newCntVendors = (int)$db->scalar("SELECT COUNT(*) FROM vendors WHERE status='pending'");
                Assertions::assertSame($cntVendors - 1, $newCntVendors);
                if ($newCntVendors > 0) {
                    Assertions::assertMatchesRegex(
                        '/href="admin\.php\?section=vendors"[^>]*>(?:(?!<\/a>).)*?<span class="admin-nav-count">' . $newCntVendors . '<\/span>/s',
                        $afterVendor['body']
                    );
                } else {
                    Assertions::assertMatchesRegex('/<a class="admin-top-quick" href="admin\.php\?section=products"/', $afterVendor['body']);
                }

                // Approve our pending product -> product count drops by 1
                $pList = $admin->get('admin.php', ['section' => 'products', 'q' => $db->prefix()]);
                $admin->submitForm($pList['body'], 'admin_product_approve', [], [], false, [
                    'id' => (string)$pendingProductId,
                ]);
                $newCntProducts = (int)$db->scalar("SELECT COUNT(*) FROM products WHERE status='pending' AND deleted_at IS NULL");
                Assertions::assertSame($cntProducts - 1, $newCntProducts);
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'NAV-T1-04',
        1,
        'nav',
        'Server-side search (?q=) and status filter (?status=) narrow product results',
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

                $tag = $db->prefix();
                $alphaName = $tag . 'AlphaProd';
                $betaName = $tag . 'BetaProd';
                $db->createProduct($vid, $cid, $mid, ['name' => $alphaName, 'status' => 'pending']);
                $db->createProduct($vid, $cid, $mid, ['name' => $betaName, 'status' => 'active']);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($email, $pass);

                $qAlpha = $admin->get('admin.php', ['section' => 'products', 'q' => $alphaName]);
                Assertions::assertHttpStatus(200, $qAlpha);
                Assertions::assertContains($alphaName, $qAlpha['body']);
                Assertions::assertNotContains($betaName, $qAlpha['body']);
                Assertions::assertContains('1 sản phẩm', $qAlpha['body']);

                $qActive = $admin->get('admin.php', ['section' => 'products', 'q' => $tag, 'status' => 'active']);
                Assertions::assertHttpStatus(200, $qActive);
                Assertions::assertContains($betaName, $qActive['body']);
                Assertions::assertNotContains($alphaName, $qActive['body']);
                Assertions::assertContains('1 sản phẩm', $qActive['body']);
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'NAV-T1-05',
        1,
        'nav',
        'Pagination across >25 rows & analytics date-range / fragment endpoints',
        ['PROJECT.md F2/F10'],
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

                $tag = $db->prefix() . 'pg_';
                $names = [];
                for ($i = 1; $i <= 28; $i++) {
                    $name = sprintf('%sItem_%02d', $tag, $i);
                    $names[] = $name;
                    $db->createProduct($vid, $cid, $mid, ['name' => $name, 'status' => 'active']);
                }

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($email, $pass);

                $p1 = $admin->get('admin.php', ['section' => 'products', 'q' => $tag]);
                Assertions::assertHttpStatus(200, $p1);
                Assertions::assertContains('Trang 1 / 2', $p1['body']);
                Assertions::assertSame(25, substr_count($p1['body'], 'data-admin-row'), 'Expected 25 rows on page 1');

                // Follow rendered page-2 link from <nav class="admin-pagination"> & discover param (!== 'page')
                ['href' => $page2Href, 'param' => $pgParam] = $admin->resolvePaginationPage2($p1['body'], 'NAV-T1-05');
                $p2FromLink = $admin->get($page2Href);
                Assertions::assertHttpStatus(200, $p2FromLink);
                Assertions::assertContains('Trang 2 / 2', $p2FromLink['body'], 'Rendered pagination link must advance to page 2');
                Assertions::assertSame(3, substr_count($p2FromLink['body'], 'data-admin-row'), 'Expected 3 remaining rows on page 2');

                // Also verify direct pagination using the extracted query parameter
                $p2Direct = $admin->get('admin.php', ['section' => 'products', 'q' => $tag, $pgParam => 2]);
                Assertions::assertHttpStatus(200, $p2Direct);
                Assertions::assertContains('Trang 2 / 2', $p2Direct['body'], "Direct ?{$pgParam}=2 parameter must select page 2");
                Assertions::assertSame(3, substr_count($p2Direct['body'], 'data-admin-row'));

                // Analytics fragment endpoint
                $frag = $admin->get('admin.php', [
                    'section' => 'analytics',
                    'from' => '2026-01-01',
                    'to' => '2026-12-31',
                    'fragment' => 'shop-rankings',
                ]);
                Assertions::assertHttpStatus(200, $frag);
                Assertions::assertContains('report-shop-grid', $frag['body']);
                Assertions::assertNotContains('<aside class="admin-sidebar"', $frag['body']);
            } finally {
                $db->cleanup();
            }
        }
    );
};
