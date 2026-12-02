<?php
declare(strict_types=1);

return static function (TestRegistry $registry): void {
    // ------------------------------------------------------------------
    // Tier 3 — Cross-Feature Pairwise & Multi-Feature Combinations (12)
    // ------------------------------------------------------------------

    $registry->register(
        'CROSS-T3-01',
        3,
        'cross',
        'Users + Vendors: create user -> create vendor -> approve syncs role & unlocks vendor_dashboard',
        ['ORIGINAL_REQUEST', 'PROJECT.md F6/F7'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'CrossPass123!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                // 1. Admin creates a client user via user_edit
                $userEmail = $db->uniq('uv_usr') . '@e2e.test';
                $userPass = 'VendorUser123!';
                $userFormPage = $admin->get('admin.php', ['section' => 'user_edit']);
                Assertions::assertHttpStatus(200, $userFormPage);
                $userForm = $admin->findFormByFields($userFormPage['body'], ['full_name', 'email', 'role', 'password']);
                $userPost = $admin->submitParsedForm($userForm, null, [
                    'full_name' => $db->uniq('UserVendor'),
                    'email' => $userEmail,
                    'phone' => '0911223344',
                    'role' => 'client',
                    'status' => '1',
                    'password' => $userPass,
                ]);
                Assertions::assertRedirectTo('admin.php?section=users', $userPost);
                $userAfter = $admin->followRedirects($userPost);
                Assertions::assertFlashSuccess($userAfter);

                $uRow = Assertions::assertDbRow($db->pdo(), 'SELECT id, role FROM users WHERE email = ?', [$userEmail]);
                $newUid = (int)$uRow['id'];
                $db->trackUser($newUid);
                Assertions::assertSame('client', (string)$uRow['role']);

                // 2. Admin creates a pending vendor for that user via vendor_edit
                $shopName = $db->uniq('CrossShop');
                $vendorFormPage = $admin->get('admin.php', ['section' => 'vendor_edit']);
                Assertions::assertHttpStatus(200, $vendorFormPage);
                $vendorForm = $admin->findFormByFields($vendorFormPage['body'], ['user_id', 'shop_name', 'address']);
                $vendorPost = $admin->submitParsedForm($vendorForm, null, [
                    'user_id' => (string)$newUid,
                    'shop_name' => $shopName,
                    'address' => '101 Pho Hue, Hai Ba Trung, Ha Noi',
                    'printer_capacity' => '4 may FDM',
                    'bank_name' => 'Vietcombank',
                    'bank_account' => '001122334455',
                    'bank_account_holder' => 'TRAN CROSS',
                    'status' => 'pending',
                ]);
                Assertions::assertRedirectTo('admin.php?section=vendors', $vendorPost);
                $vendorAfter = $admin->followRedirects($vendorPost);
                Assertions::assertFlashSuccess($vendorAfter);

                $vRow = Assertions::assertDbRow($db->pdo(), 'SELECT id, status FROM vendors WHERE user_id = ? AND shop_name = ?', [$newUid, $shopName]);
                $vid = (int)$vRow['id'];
                $db->trackVendor($vid);
                Assertions::assertSame('pending', (string)$vRow['status']);
                Assertions::assertSame('client', $db->scalar('SELECT role FROM users WHERE id = ?', [$newUid]));

                // User cannot access vendor_dashboard while vendor is pending
                /** @var CgiClient $userCli */
                $userCli = ($ctx['cgi'])();
                $userCli->loginAndFollow($userEmail, $userPass);
                Assertions::assertHttpStatus(403, $userCli->get('index.php', ['page' => 'vendor_dashboard']));

                // 3. Admin approves vendor -> users.role syncs to vendor & user accesses vendor_dashboard
                $vList = $admin->get('admin.php', ['section' => 'vendors', 'q' => $shopName]);
                $approvePost = $admin->submitForm($vList['body'], 'admin_vendor_review', [], [], false, [
                    'id' => (string)$vid,
                    'status' => 'approved',
                ]);
                Assertions::assertRedirectTo('admin.php?section=vendors', $approvePost);
                $afterApprove = $admin->followRedirects($approvePost);
                Assertions::assertFlashSuccess($afterApprove);

                Assertions::assertSame('approved', $db->scalar('SELECT status FROM vendors WHERE id = ?', [$vid]));
                Assertions::assertSame('vendor', $db->scalar('SELECT role FROM users WHERE id = ?', [$newUid]));

                /** @var CgiClient $vendorCli */
                $vendorCli = ($ctx['cgi'])();
                $loginRes = $vendorCli->login($userEmail, $userPass);
                Assertions::assertRedirectTo('index.php?page=vendor_dashboard', $loginRes);
                $dashRes = $vendorCli->followRedirects($loginRes);
                Assertions::assertHttpStatus(200, $dashRes);
                Assertions::assertContains($shopName, $dashRes['body']);
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'CROSS-T3-02',
        3,
        'cross',
        'Vendors + Products + Nav: vendor approval -> pending product -> badge/API/bell update -> approve shows in catalog',
        ['PROJECT.md F1/F4/F6/F10'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'CrossPass123!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                $sellerEmail = $db->uniq('seller') . '@e2e.test';
                $sellerId = $db->createUser(['email' => $sellerEmail, 'plain_password' => $pass, 'role' => 'client', 'status' => 1]);
                $shopName = $db->uniq('NavBadgeShop');
                $vid = $db->createVendor($sellerId, ['shop_name' => $shopName, 'status' => 'pending']);
                $cid = $db->createCategory(['status' => 1]);
                $mid = $db->createMaterial($vid);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                $apiBeforeVendor = $admin->parseJson($admin->get('admin_api.php'));
                $pendingShopsBefore = (int)$apiBeforeVendor['stats']['pending_shops'];
                Assertions::assertTrue($pendingShopsBefore >= 1, 'Expected pending_shops >= 1');

                // Approve vendor -> pending_shops decrements by 1
                $vList = $admin->get('admin.php', ['section' => 'vendors', 'q' => $shopName]);
                $vApprove = $admin->submitForm($vList['body'], 'admin_vendor_review', [], [], false, [
                    'id' => (string)$vid,
                    'status' => 'approved',
                ]);
                Assertions::assertRedirectTo('admin.php?section=vendors', $vApprove);

                $apiAfterVendor = $admin->parseJson($admin->get('admin_api.php'));
                Assertions::assertSame($pendingShopsBefore - 1, (int)$apiAfterVendor['stats']['pending_shops']);
                $pendingProdBaseline = (int)$apiAfterVendor['stats']['pending_products'];

                // Approved vendor submits a product via HTTP -> status forced to pending
                /** @var CgiClient $vendor */
                $vendor = ($ctx['cgi'])();
                $vendor->loginAndFollow($sellerEmail, $pass);
                $vEdit = $vendor->get('index.php', ['page' => 'vendor_product_edit']);
                Assertions::assertHttpStatus(200, $vEdit);

                $prodName = $db->uniq('NavProd');
                $vPost = $vendor->submitForm(
                    $vEdit['body'],
                    'vendor_product_save',
                    [
                        'category_id' => (string)$cid,
                        'material_id' => (string)$mid,
                        'name' => $prodName,
                        'price' => '180000',
                        'stock' => '9',
                        'dimensions' => '120x80x60 mm',
                        'shipping_weight_grams' => '350',
                        'shipping_length_cm' => '18',
                        'shipping_width_cm' => '14',
                        'shipping_height_cm' => '10',
                    ],
                    ['image' => ['filename' => 'prod.png', 'mime' => 'image/png', 'bytes' => CgiClient::makePngBytes()]]
                );
                Assertions::assertRedirectTo('index.php?page=vendor_products', $vPost);

                $pRow = Assertions::assertDbRow($db->pdo(), 'SELECT id, status FROM products WHERE name = ?', [$prodName]);
                $pid = (int)$pRow['id'];
                $db->trackProduct($pid);
                Assertions::assertSame('pending', (string)$pRow['status']);
                $imgRow = $db->row('SELECT image_path FROM product_images WHERE product_id = ?', [$pid]);
                if ($imgRow && !empty($imgRow['image_path'])) {
                    $db->trackUpload((string)$imgRow['image_path']);
                }

                // Dashboard, admin_api.php, sidebar badge & notification bell reflect pending product
                $apiWithProd = $admin->parseJson($admin->get('admin_api.php'));
                $expectedPendingProd = $pendingProdBaseline + 1;
                Assertions::assertSame($expectedPendingProd, (int)$apiWithProd['stats']['pending_products']);

                $dashBefore = $admin->get('admin.php', ['section' => 'dashboard']);
                Assertions::assertHttpStatus(200, $dashBefore);
                Assertions::assertMatchesRegex(
                    '/href="admin\.php\?section=products"[^>]*>(?:(?!<\/a>).)*?<span class="admin-nav-count">' . $expectedPendingProd . '<\/span>/s',
                    $dashBefore['body']
                );
                if ((int)$apiWithProd['stats']['pending_shops'] === 0) {
                    Assertions::assertMatchesRegex(
                        '/<a class="admin-top-quick" href="admin\.php\?section=products"/',
                        $dashBefore['body']
                    );
                }

                // Storefront catalog hides pending product
                /** @var CgiClient $guest */
                $guest = ($ctx['cgi'])();
                $catBefore = $guest->get('index.php', ['page' => 'catalog', 'q' => $prodName]);
                Assertions::assertNotContains($prodName, $catBefore['body']);

                // Admin approves product -> badge & API decrement, catalog shows product
                $pList = $admin->get('admin.php', ['section' => 'products', 'q' => $prodName]);
                $pApprove = $admin->submitForm($pList['body'], 'admin_product_approve', [], [], false, ['id' => (string)$pid]);
                Assertions::assertRedirectTo('admin.php?section=products', $pApprove);
                $afterApprove = $admin->followRedirects($pApprove);
                Assertions::assertFlashSuccess($afterApprove);

                $apiAfterProd = $admin->parseJson($admin->get('admin_api.php'));
                Assertions::assertSame($pendingProdBaseline, (int)$apiAfterProd['stats']['pending_products']);

                $catAfter = $guest->get('index.php', ['page' => 'catalog', 'q' => $prodName]);
                Assertions::assertHttpStatus(200, $catAfter);
                Assertions::assertContains($prodName, $catAfter['body']);
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'CROSS-T3-03',
        3,
        'cross',
        'Categories + Products: toggle category hides/restores catalog & guarded delete blocks on soft-deleted product',
        ['ORIGINAL_REQUEST', 'PROJECT.md F4/F5'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'CrossPass123!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                $vUid = $db->createUser(['role' => 'vendor', 'status' => 1]);
                $vid = $db->createVendor($vUid, ['status' => 'approved']);
                $mid = $db->createMaterial($vid);

                $catName = $db->uniq('ToggleCat');
                $catId = $db->createCategory(['name' => $catName, 'status' => 1]);
                $emptyCatName = $db->uniq('EmptyCat');
                $emptyCatId = $db->createCategory(['name' => $emptyCatName, 'status' => 1]);

                $prodName = $db->uniq('CatToggleProd');
                $pid = $db->createProduct($vid, $catId, $mid, ['name' => $prodName, 'status' => 'active']);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);
                /** @var CgiClient $guest */
                $guest = ($ctx['cgi'])();

                // Initially visible in catalog
                Assertions::assertContains($prodName, $guest->get('index.php', ['page' => 'catalog', 'q' => $prodName])['body']);

                // Toggle category off -> hidden from catalog
                $cList1 = $admin->get('admin.php', ['section' => 'categories', 'q' => $catName]);
                $toggleOff = $admin->submitForm($cList1['body'], 'admin_category_toggle', [], [], false, ['id' => (string)$catId]);
                Assertions::assertRedirectTo('admin.php?section=categories', $toggleOff);
                Assertions::assertSame(0, (int)$db->scalar('SELECT status FROM categories WHERE id = ?', [$catId]));

                $catOff = $guest->get('index.php', ['page' => 'catalog', 'q' => $prodName]);
                Assertions::assertNotContains($prodName, $catOff['body']);

                // Toggle category back on -> visible again in catalog
                $cList2 = $admin->get('admin.php', ['section' => 'categories', 'q' => $catName]);
                $toggleOn = $admin->submitForm($cList2['body'], 'admin_category_toggle', [], [], false, ['id' => (string)$catId]);
                Assertions::assertRedirectTo('admin.php?section=categories', $toggleOn);
                Assertions::assertSame(1, (int)$db->scalar('SELECT status FROM categories WHERE id = ?', [$catId]));
                Assertions::assertContains($prodName, $guest->get('index.php', ['page' => 'catalog', 'q' => $prodName])['body']);

                // Soft-delete the only product in $catId -> guarded delete must still block
                $pList = $admin->get('admin.php', ['section' => 'products', 'q' => $prodName]);
                $softDel = $admin->submitForm($pList['body'], 'admin_product_delete', [], [], false, ['id' => (string)$pid]);
                Assertions::assertRedirectTo('admin.php?section=products', $softDel);
                Assertions::assertTrue($db->scalar('SELECT deleted_at FROM products WHERE id = ?', [$pid]) !== null);

                $cList3 = $admin->get('admin.php', ['section' => 'categories', 'q' => $catName]);
                $csrf = $admin->extractCsrf($cList3['body']);
                $blockedDel = $admin->postForm('admin.php?section=categories', [
                    'csrf' => $csrf,
                    'action' => 'admin_category_delete',
                    'id' => (string)$catId,
                ]);
                Assertions::assertHttpStatus(200, $blockedDel);
                Assertions::assertErrorBanner($blockedDel);
                Assertions::assertDbRow($db->pdo(), 'SELECT id FROM categories WHERE id = ?', [$catId]);

                // Delete empty category with 0 products -> succeeds
                $cListEmpty = $admin->get('admin.php', ['section' => 'categories', 'q' => $emptyCatName]);
                $okDel = $admin->submitForm($cListEmpty['body'], 'admin_category_delete', [], [], false, ['id' => (string)$emptyCatId]);
                Assertions::assertRedirectTo('admin.php?section=categories', $okDel);
                Assertions::assertDbMissing($db->pdo(), 'SELECT id FROM categories WHERE id = ?', [$emptyCatId]);
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'CROSS-T3-04',
        3,
        'cross',
        'Products + Orders + Auth: soft-delete hides storefront while order_detail & my_orders preserve item -> restore',
        ['ORIGINAL_REQUEST', 'PROJECT.md F4/F8'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'CrossPass123!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                $buyerEmail = $db->uniq('buyer') . '@e2e.test';
                $buyerId = $db->createUser(['email' => $buyerEmail, 'plain_password' => $pass, 'role' => 'client', 'status' => 1]);
                $vUid = $db->createUser(['role' => 'vendor', 'status' => 1]);
                $vid = $db->createVendor($vUid, ['status' => 'approved']);
                $cid = $db->createCategory(['status' => 1]);
                $mid = $db->createMaterial($vid);
                $prodName = $db->uniq('OrdSoftDel');
                $pid = $db->createProduct($vid, $cid, $mid, ['name' => $prodName, 'price' => 160000, 'stock' => 5, 'status' => 'active']);

                $orderCode = strtoupper('E2E' . $db->runId() . 'X04');
                $oid = $db->createOrder($buyerId, $vid, ['order_code' => $orderCode, 'total_amount' => 185000, 'order_status' => 'pending']);
                $db->createOrderItem($oid, $pid, ['quantity' => 1, 'unit_price' => 160000]);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);
                /** @var CgiClient $buyer */
                $buyer = ($ctx['cgi'])();
                $buyer->loginAndFollow($buyerEmail, $pass);

                // Soft-delete product
                $pList = $admin->get('admin.php', ['section' => 'products', 'q' => $prodName]);
                $delPost = $admin->submitForm($pList['body'], 'admin_product_delete', [], [], false, ['id' => (string)$pid]);
                Assertions::assertRedirectTo('admin.php?section=products', $delPost);

                // Storefront product&id= returns 404 & catalog hides it
                Assertions::assertHttpStatus(404, $buyer->get('index.php', ['page' => 'product', 'id' => $pid]));
                Assertions::assertNotContains($prodName, $buyer->get('index.php', ['page' => 'catalog', 'q' => $prodName])['body']);

                // Buyer my_orders and Admin order_detail preserve order item intact
                $myOrders = $buyer->get('index.php', ['page' => 'my_orders']);
                Assertions::assertHttpStatus(200, $myOrders);
                Assertions::assertContains($orderCode, $myOrders['body']);
                Assertions::assertContains($prodName, $myOrders['body']);

                $orderDetail = $admin->get('admin.php', ['section' => 'order_detail', 'id' => $oid]);
                Assertions::assertHttpStatus(200, $orderDetail);
                Assertions::assertContains($orderCode, $orderDetail['body']);
                Assertions::assertContains($prodName, $orderDetail['body']);

                // Admin restores product from Trash
                $trashList = $admin->get('admin.php', ['section' => 'products', 'q' => $prodName, 'trash' => '1']);
                Assertions::assertContains($prodName, $trashList['body']);
                $restorePost = $admin->submitForm($trashList['body'], 'admin_product_restore', [], [], false, ['id' => (string)$pid]);
                Assertions::assertRedirectTo('admin.php?section=products', $restorePost);
                Assertions::assertSame(null, $db->scalar('SELECT deleted_at FROM products WHERE id = ?', [$pid]));
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'CROSS-T3-05',
        3,
        'cross',
        'Users + Auth + Products: lock vendor user invalidates session & hides storefront -> unlock restores',
        ['ORIGINAL_REQUEST', 'PROJECT.md F4/F7'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'CrossPass123!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                $vEmail = $db->uniq('vlock') . '@e2e.test';
                $vUid = $db->createUser(['email' => $vEmail, 'plain_password' => $pass, 'role' => 'vendor', 'status' => 1]);
                $vid = $db->createVendor($vUid, ['status' => 'approved']);
                $cid = $db->createCategory(['status' => 1]);
                $mid = $db->createMaterial($vid);
                $prodName = $db->uniq('LockCascadeProd');
                $pid = $db->createProduct($vid, $cid, $mid, ['name' => $prodName, 'status' => 'active']);

                /** @var CgiClient $vendor */
                $vendor = ($ctx['cgi'])();
                $vendor->loginAndFollow($vEmail, $pass);
                Assertions::assertHttpStatus(200, $vendor->get('index.php', ['page' => 'vendor_dashboard']));

                /** @var CgiClient $guest */
                $guest = ($ctx['cgi'])();
                Assertions::assertContains($prodName, $guest->get('index.php', ['page' => 'catalog', 'q' => $prodName])['body']);
                Assertions::assertHttpStatus(200, $guest->get('index.php', ['page' => 'product', 'id' => $pid]));

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                // Lock vendor user
                $uList1 = $admin->get('admin.php', ['section' => 'users', 'q' => $vEmail]);
                $lockPost = $admin->submitForm($uList1['body'], 'admin_user_toggle', [], [], false, ['id' => (string)$vUid]);
                Assertions::assertRedirectTo('admin.php?section=users', $lockPost);
                Assertions::assertSame(0, (int)$db->scalar('SELECT status FROM users WHERE id = ?', [$vUid]));

                // Active vendor session invalidated -> 303 to login
                $kicked = $vendor->get('index.php', ['page' => 'vendor_products']);
                Assertions::assertRedirectTo('index.php?page=login', $kicked);

                // Storefront hides vendor's active products
                Assertions::assertNotContains($prodName, $guest->get('index.php', ['page' => 'catalog', 'q' => $prodName])['body']);
                Assertions::assertHttpStatus(404, $guest->get('index.php', ['page' => 'product', 'id' => $pid]));

                // Unlock vendor user -> login & storefront restored
                $uList2 = $admin->get('admin.php', ['section' => 'users', 'q' => $vEmail]);
                $unlockPost = $admin->submitForm($uList2['body'], 'admin_user_toggle', [], [], false, ['id' => (string)$vUid]);
                Assertions::assertRedirectTo('admin.php?section=users', $unlockPost);
                Assertions::assertSame(1, (int)$db->scalar('SELECT status FROM users WHERE id = ?', [$vUid]));

                $relogin = $vendor->login($vEmail, $pass);
                Assertions::assertRedirectTo('index.php?page=vendor_dashboard', $relogin);
                Assertions::assertHttpStatus(200, $vendor->followRedirects($relogin));
                Assertions::assertContains($prodName, $guest->get('index.php', ['page' => 'catalog', 'q' => $prodName])['body']);
                Assertions::assertHttpStatus(200, $guest->get('index.php', ['page' => 'product', 'id' => $pid]));
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'CROSS-T3-06',
        3,
        'cross',
        'Users + Vendors + Guard: vendor rejection demotes role only when no other approved vendor exists & never demotes admin',
        ['ORIGINAL_REQUEST', 'PROJECT.md F6/F7'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'CrossPass123!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                // Case A: Single-vendor user -> demotes to client
                $uSingle = $db->createUser(['role' => 'vendor', 'status' => 1]);
                $vSingle = $db->createVendor($uSingle, ['status' => 'approved']);

                // Case B: User with two approved vendors -> stays vendor while second remains approved
                $uMulti = $db->createUser(['role' => 'vendor', 'status' => 1]);
                $vMultiA = $db->createVendor($uMulti, ['status' => 'approved']);
                $vMultiB = $db->createVendor($uMulti, ['status' => 'approved']);

                // Case C: Admin user owning an approved vendor -> stays admin
                $uAdminOwner = $db->createUser(['role' => 'admin', 'status' => 1]);
                $vAdmin = $db->createVendor($uAdminOwner, ['status' => 'approved']);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                foreach ([$vSingle, $vMultiA, $vAdmin] as $vid) {
                    $edit = $admin->get('admin.php', ['section' => 'vendor_edit', 'id' => $vid]);
                    Assertions::assertHttpStatus(200, $edit);
                    $form = $admin->findFormByFields($edit['body'], ['shop_name', 'address']);
                    $post = $admin->submitParsedForm($form, null, ['status' => 'rejected']);
                    Assertions::assertRedirectTo('admin.php?section=vendors', $post);
                    Assertions::assertSame('rejected', $db->scalar('SELECT status FROM vendors WHERE id = ?', [$vid]));
                }

                Assertions::assertSame('client', $db->scalar('SELECT role FROM users WHERE id = ?', [$uSingle]));
                Assertions::assertSame('approved', $db->scalar('SELECT status FROM vendors WHERE id = ?', [$vMultiB]));
                Assertions::assertSame('vendor', $db->scalar('SELECT role FROM users WHERE id = ?', [$uMulti]));
                Assertions::assertSame('admin', $db->scalar('SELECT role FROM users WHERE id = ?', [$uAdminOwner]));
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'CROSS-T3-07',
        3,
        'cross',
        'Orders + Payouts: complete COD order via order_detail -> cod_collections + held -> settle -> payout paid',
        ['ORIGINAL_REQUEST', 'PROJECT.md F8/F9'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'CrossPass123!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                $buyerId = $db->createUser(['role' => 'client', 'status' => 1]);
                $vEmail = $db->uniq('vcod') . '@e2e.test';
                $vUid = $db->createUser(['email' => $vEmail, 'plain_password' => $pass, 'role' => 'vendor', 'status' => 1]);
                $shopName = $db->uniq('CodPayoutShop');
                $vid = $db->createVendor($vUid, ['shop_name' => $shopName, 'status' => 'approved']);
                $oid = $db->createOrder($buyerId, $vid, [
                    'payment_method' => 'cod',
                    'order_status' => 'pending',
                    'total_amount' => 200000,
                ]);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                foreach (['printing', 'shipping', 'completed'] as $stage) {
                    $detail = $admin->get('admin.php', ['section' => 'order_detail', 'id' => $oid]);
                    Assertions::assertHttpStatus(200, $detail);
                    $statusForm = null;
                    foreach ($admin->extractForms($detail['body']) as $f) {
                        $act = (string)($f['fields']['action'] ?? '');
                        $hasStatus = in_array('next_status', $f['all_field_names'], true)
                            || in_array('order_status', $f['all_field_names'], true)
                            || in_array('status', $f['all_field_names'], true);
                        if (str_contains($act, 'status') || ($hasStatus && !in_array('receiver_name', $f['all_field_names'], true))) {
                            $statusForm = $f;
                            break;
                        }
                    }
                    Assertions::assertTrue($statusForm !== null, "Missing status form on order_detail for stage={$stage}");
                    $sKey = in_array('next_status', $statusForm['all_field_names'], true)
                        ? 'next_status'
                        : (in_array('order_status', $statusForm['all_field_names'], true) ? 'order_status' : 'status');
                    $post = $admin->submitParsedForm($statusForm, null, [$sKey => $stage]);
                    Assertions::assertRedirectTo('order_detail', $post);
                }

                Assertions::assertDbRow($db->pdo(), 'SELECT order_id FROM cod_collections WHERE order_id = ?', [$oid]);
                $earnHeld = Assertions::assertDbRow($db->pdo(), 'SELECT * FROM vendor_earnings WHERE order_id = ?', [$oid]);
                Assertions::assertSame('held', (string)$earnHeld['status']);
                Assertions::assertSame(190000, (int)$earnHeld['net_amount']);

                // Settle COD order -> eligible
                $stlRef = $db->uniq('STL_X7');
                $payPage = $admin->get('admin.php', ['section' => 'payouts']);
                $stlPost = $admin->submitForm($payPage['body'], 'admin_payout_settle', ['bank_reference' => $stlRef], [], false, ['id' => (string)$oid]);
                Assertions::assertRedirectTo('admin.php?section=payouts', $stlPost);
                Assertions::assertSame('eligible', $db->scalar('SELECT status FROM vendor_earnings WHERE order_id = ?', [$oid]));

                // Vendor requests payout
                /** @var CgiClient $vendor */
                $vendor = ($ctx['cgi'])();
                $vendor->loginAndFollow($vEmail, $pass);
                $vPay = $vendor->get('index.php', ['page' => 'vendor_payouts']);
                Assertions::assertHttpStatus(200, $vPay);
                Assertions::assertContains('190.000đ', $vPay['body']);

                $reqPost = $vendor->submitForm($vPay['body'], 'vendor_payout_request', [
                    'amount' => '190000',
                    'bank_name' => 'Vietcombank',
                    'bank_account' => '001199887766',
                    'bank_holder' => 'NGUYEN TEST',
                ]);
                Assertions::assertRedirectTo('index.php?page=vendor_payouts', $reqPost);
                $pRow = Assertions::assertDbRow($db->pdo(), 'SELECT id FROM vendor_payouts WHERE vendor_id = ? ORDER BY id DESC LIMIT 1', [$vid]);
                $payoutId = (int)$pRow['id'];
                $db->trackPayout($payoutId);

                // Admin claims & marks paid
                $admList = $admin->get('admin.php', ['section' => 'payouts', 'q' => $shopName]);
                $claimPost = $admin->submitForm($admList['body'], 'admin_payout_claim', [], [], false, ['id' => (string)$payoutId]);
                Assertions::assertRedirectTo('admin.php?section=payouts', $claimPost);

                $admList2 = $admin->get('admin.php', ['section' => 'payouts', 'q' => $shopName]);
                $payRef = $db->uniq('PAY_X7');
                $db->trackBankRef($payRef);
                $paidPost = $admin->submitForm($admList2['body'], 'admin_payout_paid', ['bank_reference' => $payRef], [], false, ['id' => (string)$payoutId]);
                Assertions::assertRedirectTo('admin.php?section=payouts', $paidPost);

                $earnPaid = Assertions::assertDbRow($db->pdo(), 'SELECT status, payout_reference FROM vendor_earnings WHERE order_id = ?', [$oid]);
                Assertions::assertSame('paid', (string)$earnPaid['status']);
                Assertions::assertSame($payRef, (string)$earnPaid['payout_reference']);
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'CROSS-T3-08',
        3,
        'cross',
        'Orders + Wallet + Products: pending wallet order shipping edit -> cancel restores stock, credits wallet & cancels earnings',
        ['ORIGINAL_REQUEST', 'PROJECT.md F4/F8'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'CrossPass123!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                $buyerId = $db->createUser(['role' => 'client', 'status' => 1]);
                $db->createWalletAccount($buyerId, 100000);
                $vUid = $db->createUser(['role' => 'vendor', 'status' => 1]);
                $vid = $db->createVendor($vUid, ['status' => 'approved']);
                $cid = $db->createCategory(['status' => 1]);
                $mid = $db->createMaterial($vid);
                $pid = $db->createProduct($vid, $cid, $mid, ['stock' => 6, 'price' => 100000]);

                $oid = $db->createOrder($buyerId, $vid, [
                    'payment_method' => 'wallet',
                    'order_status' => 'pending',
                    'total_amount' => 200000,
                ]);
                $db->createOrderItem($oid, $pid, ['quantity' => 2, 'unit_price' => 100000]);
                $db->createWalletTransaction($buyerId, 'debit', 200000, 100000, 'order_payment', 'orders', $oid);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                // Edit shipping contact while pending
                $d1 = $admin->get('admin.php', ['section' => 'order_detail', 'id' => $oid]);
                Assertions::assertHttpStatus(200, $d1);
                $shipForm = $admin->findFormByFields($d1['body'], ['receiver_name', 'receiver_phone', 'shipping_address']);
                $shipPost = $admin->submitParsedForm($shipForm, null, [
                    'receiver_name' => 'Le Thi Edit',
                    'receiver_phone' => '0944556677',
                    'shipping_address' => '555 Kim Ma, Ba Dinh, Ha Noi',
                ]);
                Assertions::assertRedirectTo('order_detail', $shipPost);
                Assertions::assertSame('Le Thi Edit', $db->scalar('SELECT receiver_name FROM orders WHERE id = ?', [$oid]));

                // Cancel order
                $d2 = $admin->get('admin.php', ['section' => 'order_detail', 'id' => $oid]);
                $cancelForm = null;
                foreach ($admin->extractForms($d2['body']) as $f) {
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
                Assertions::assertTrue($cancelForm !== null, 'Expected cancel form on pending order_detail');
                $cancelPost = $admin->submitParsedForm($cancelForm);
                Assertions::assertRedirectTo('order_detail', $cancelPost);
                Assertions::assertFlashSuccess($admin->followRedirects($cancelPost));

                Assertions::assertSame('cancelled', $db->scalar('SELECT order_status FROM orders WHERE id = ?', [$oid]));
                Assertions::assertSame(8, (int)$db->scalar('SELECT stock FROM products WHERE id = ?', [$pid]));
                Assertions::assertSame(300000, (int)$db->scalar('SELECT balance FROM wallet_accounts WHERE user_id = ?', [$buyerId]));
                $refundTx = Assertions::assertDbRow(
                    $db->pdo(),
                    "SELECT * FROM wallet_transactions WHERE user_id = ? AND type = 'order_refund' AND reference_type = 'orders' AND reference_id = ?",
                    [$buyerId, $oid]
                );
                Assertions::assertSame(200000, (int)$refundTx['amount']);
                Assertions::assertSame('credit', (string)$refundTx['direction']);

                $earnStatus = $db->scalar('SELECT status FROM vendor_earnings WHERE order_id = ?', [$oid]);
                Assertions::assertTrue($earnStatus === false || $earnStatus === 'cancelled', 'Cancelled order must not leave active vendor_earnings');
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'CROSS-T3-09',
        3,
        'cross',
        'Orders + Payouts Exclusion: cancelled wallet & COD orders excluded from payout_available_orders & settle',
        ['ORIGINAL_REQUEST', 'PROJECT.md F8/F9'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'CrossPass123!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                $buyerId = $db->createUser(['role' => 'client', 'status' => 1]);
                $vEmail = $db->uniq('vexcl') . '@e2e.test';
                $vUid = $db->createUser(['email' => $vEmail, 'plain_password' => $pass, 'role' => 'vendor', 'status' => 1]);
                $vid = $db->createVendor($vUid, ['status' => 'approved']);

                $walCode = strtoupper('E2E' . $db->runId() . 'CANCW');
                $oidWal = $db->createOrder($buyerId, $vid, [
                    'order_code' => $walCode,
                    'payment_method' => 'wallet',
                    'order_status' => 'cancelled',
                    'total_amount' => 150000,
                ]);
                $db->createWalletTransaction($buyerId, 'debit', 150000, 0, 'order_payment', 'orders', $oidWal);

                $codCode = strtoupper('E2E' . $db->runId() . 'CANCC');
                $oidCod = $db->createOrder($buyerId, $vid, [
                    'order_code' => $codCode,
                    'payment_method' => 'cod',
                    'order_status' => 'cancelled',
                    'total_amount' => 180000,
                ]);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                $payoutPage = $admin->get('admin.php', ['section' => 'payouts']);
                Assertions::assertHttpStatus(200, $payoutPage);
                Assertions::assertNotContains($walCode, $payoutPage['body']);
                Assertions::assertNotContains($codCode, $payoutPage['body']);

                $csrf = $admin->extractCsrf($payoutPage['body']);
                foreach ([$oidWal, $oidCod] as $cid) {
                    $res = $admin->postForm('admin.php?section=payouts', [
                        'csrf' => $csrf,
                        'action' => 'admin_payout_settle',
                        'id' => (string)$cid,
                        'bank_reference' => $db->uniq('CANC_STL'),
                    ]);
                    Assertions::assertHttpStatus(200, $res);
                    Assertions::assertErrorBanner($res);
                    Assertions::assertDbMissing($db->pdo(), 'SELECT order_id FROM vendor_order_settlements WHERE order_id = ?', [$cid]);
                    Assertions::assertDbMissing($db->pdo(), 'SELECT order_id FROM vendor_earnings WHERE order_id = ?', [$cid]);
                }

                /** @var CgiClient $vendor */
                $vendor = ($ctx['cgi'])();
                $vendor->loginAndFollow($vEmail, $pass);
                $vPay = $vendor->get('index.php', ['page' => 'vendor_payouts']);
                Assertions::assertHttpStatus(200, $vPay);
                Assertions::assertContains('0đ', $vPay['body']);
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'CROSS-T3-10',
        3,
        'cross',
        'Payouts + Wallet: withdrawal_bank_receipts bank_reference unique across both domains',
        ['ORIGINAL_REQUEST', 'PROJECT.md F9'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'CrossPass123!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $adminId = $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                $wEmail = $db->uniq('wuser') . '@e2e.test';
                $wUid = $db->createUser(['email' => $wEmail, 'role' => 'client', 'status' => 1]);
                $db->createWalletAccount($wUid, 50000);
                $wid1 = $db->createWalletWithdrawal($wUid, 60000, ['status' => 'processing', 'handled_by' => $adminId]);
                $wid2 = $db->createWalletWithdrawal($wUid, 70000, ['status' => 'processing', 'handled_by' => $adminId]);

                $vUid = $db->createUser(['role' => 'vendor', 'status' => 1]);
                $shopName = $db->uniq('CrossRecShop');
                $vid = $db->createVendor($vUid, ['shop_name' => $shopName, 'status' => 'approved']);
                $pid1 = $db->createVendorPayout($vid, 80000, ['status' => 'processing', 'handled_by' => $adminId]);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                // Direction 1: wallet paid with $refA -> payout paid with $refA rejected
                $refA = $db->uniq('XREC_A');
                $db->trackBankRef($refA);
                $wList = $admin->get('admin.php', ['section' => 'wallet_withdrawals', 'q' => $wEmail]);
                $wPaid = $admin->submitForm($wList['body'], 'admin_wallet_withdraw_paid', ['bank_reference' => $refA], [], false, ['id' => (string)$wid1]);
                Assertions::assertRedirectTo('admin.php?section=wallet_withdrawals', $wPaid);
                Assertions::assertSame('paid', $db->scalar('SELECT status FROM wallet_withdrawals WHERE id = ?', [$wid1]));

                $pList = $admin->get('admin.php', ['section' => 'payouts', 'q' => $shopName]);
                $pDup = $admin->submitForm($pList['body'], 'admin_payout_paid', ['bank_reference' => $refA], [], false, ['id' => (string)$pid1]);
                Assertions::assertHttpStatus(200, $pDup);
                Assertions::assertErrorBanner($pDup, 'Dữ liệu đã tồn tại hoặc bị ràng buộc.');
                Assertions::assertSame('processing', $db->scalar('SELECT status FROM vendor_payouts WHERE id = ?', [$pid1]));

                // Direction 2: payout paid with $refB -> wallet paid with $refB rejected, distinct $refC succeeds
                $refB = $db->uniq('XREC_B');
                $db->trackBankRef($refB);
                $pPaid = $admin->submitForm($pList['body'], 'admin_payout_paid', ['bank_reference' => $refB], [], false, ['id' => (string)$pid1]);
                Assertions::assertRedirectTo('admin.php?section=payouts', $pPaid);
                Assertions::assertSame('paid', $db->scalar('SELECT status FROM vendor_payouts WHERE id = ?', [$pid1]));

                $wList2 = $admin->get('admin.php', ['section' => 'wallet_withdrawals', 'q' => $wEmail]);
                $wDup = $admin->submitForm($wList2['body'], 'admin_wallet_withdraw_paid', ['bank_reference' => $refB], [], false, ['id' => (string)$wid2]);
                Assertions::assertHttpStatus(200, $wDup);
                Assertions::assertErrorBanner($wDup, 'Dữ liệu đã tồn tại hoặc bị ràng buộc.');
                Assertions::assertSame('processing', $db->scalar('SELECT status FROM wallet_withdrawals WHERE id = ?', [$wid2]));

                $refC = $db->uniq('XREC_C');
                $db->trackBankRef($refC);
                $wOk = $admin->submitForm($wList2['body'], 'admin_wallet_withdraw_paid', ['bank_reference' => $refC], [], false, ['id' => (string)$wid2]);
                Assertions::assertRedirectTo('admin.php?section=wallet_withdrawals', $wOk);
                Assertions::assertSame('paid', $db->scalar('SELECT status FROM wallet_withdrawals WHERE id = ?', [$wid2]));
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'CROSS-T3-11',
        3,
        'cross',
        'Nav + Orders + Payouts + Wallet: multi-page ?pg=2 pagination & navigation to all detail views',
        ['PROJECT.md F2/F6/F7/F8/F9'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'CrossPass123!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                $uEmail = $db->uniq('navwal') . '@e2e.test';
                $uId = $db->createUser(['email' => $uEmail, 'full_name' => $db->uniq('NavWalUser'), 'role' => 'client', 'status' => 1]);
                $db->createWalletAccount($uId, 100000);

                $vUid = $db->createUser(['role' => 'vendor', 'status' => 1]);
                $shopName = $db->uniq('NavPayShop');
                $vid = $db->createVendor($vUid, ['shop_name' => $shopName, 'status' => 'approved']);

                $ordTag = strtoupper('E2E' . $db->runId() . 'NV');
                $firstOid = 0;
                $firstPid = 0;
                $firstWid = 0;
                for ($i = 1; $i <= 27; $i++) {
                    $oid = $db->createOrder($uId, $vid, ['order_code' => sprintf('%s%02d', $ordTag, $i), 'order_status' => 'pending']);
                    $pid = $db->createVendorPayout($vid, 40000 + $i * 500, ['status' => 'pending']);
                    $wid = $db->createWalletWithdrawal($uId, 20000 + $i * 500, ['status' => 'pending']);
                    if ($i === 1) {
                        $firstOid = $oid;
                        $firstPid = $pid;
                        $firstWid = $wid;
                    }
                }

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                $targets = [
                    ['section' => 'orders', 'q' => $ordTag, 'detail_section' => 'order_detail', 'detail_id' => $firstOid],
                    ['section' => 'payouts', 'q' => $shopName, 'detail_section' => 'payout_detail', 'detail_id' => $firstPid],
                    ['section' => 'wallet_withdrawals', 'q' => $uEmail, 'detail_section' => 'wallet_withdraw_detail', 'detail_id' => $firstWid],
                ];

                foreach ($targets as $t) {
                    $p1 = $admin->get('admin.php', ['section' => $t['section'], 'q' => $t['q']]);
                    Assertions::assertHttpStatus(200, $p1);
                    Assertions::assertContains('Trang 1 / 2', $p1['body']);
                    Assertions::assertSame(25, substr_count($p1['body'], 'data-admin-row'));

                    ['href' => $pg2Href, 'param' => $pgParam] = $admin->resolvePaginationPage2($p1['body'], 'CROSS-T3-11:' . $t['section']);
                    Assertions::assertSame('pg', $pgParam);
                    $p2 = $admin->get($pg2Href);
                    Assertions::assertHttpStatus(200, $p2);
                    Assertions::assertContains('Trang 2 / 2', $p2['body']);
                    Assertions::assertSame(2, substr_count($p2['body'], 'data-admin-row'));

                    $detailHref = 'admin.php?section=' . $t['detail_section'] . '&id=' . $t['detail_id'];
                    Assertions::assertContains($detailHref, $p2['body'], "Expected detail link {$detailHref} on page 2 of {$t['section']}");
                    $detailRes = $admin->get($detailHref);
                    Assertions::assertHttpStatus(200, $detailRes, "GET {$detailHref}");
                }

                // Also verify user_detail & vendor_detail links and 200 responses
                $uList = $admin->get('admin.php', ['section' => 'users', 'q' => $uEmail]);
                Assertions::assertContains("admin.php?section=user_detail&id={$uId}", $uList['body']);
                Assertions::assertHttpStatus(200, $admin->get('admin.php', ['section' => 'user_detail', 'id' => $uId]));

                $vList = $admin->get('admin.php', ['section' => 'vendors', 'q' => $shopName]);
                Assertions::assertContains("admin.php?section=vendor_detail&id={$vid}", $vList['body']);
                Assertions::assertHttpStatus(200, $admin->get('admin.php', ['section' => 'vendor_detail', 'id' => $vid]));
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'CROSS-T3-12',
        3,
        'cross',
        'Auth + Orders + Users: locking client keeps admin order_detail/user_detail intact, blocks client cancel, protects admins',
        ['ORIGINAL_REQUEST', 'PROJECT.md F7/F8'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'CrossPass123!';
                $adminAEmail = $db->uniq('admA') . '@e2e.test';
                $adminBEmail = $db->uniq('admB') . '@e2e.test';
                $adminAId = $db->createUser(['email' => $adminAEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);
                $adminBId = $db->createUser(['email' => $adminBEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                $clientEmail = $db->uniq('cli') . '@e2e.test';
                $clientId = $db->createUser(['email' => $clientEmail, 'plain_password' => $pass, 'role' => 'client', 'status' => 1]);
                $vUid = $db->createUser(['role' => 'vendor', 'status' => 1]);
                $vid = $db->createVendor($vUid, ['status' => 'approved']);
                $orderCode = strtoupper('E2E' . $db->runId() . 'X12');
                $oid = $db->createOrder($clientId, $vid, ['order_code' => $orderCode, 'order_status' => 'pending']);

                /** @var CgiClient $client */
                $client = ($ctx['cgi'])();
                $client->loginAndFollow($clientEmail, $pass);
                $myOrdersBefore = $client->get('index.php', ['page' => 'my_orders']);
                Assertions::assertHttpStatus(200, $myOrdersBefore);
                $clientCsrf = $client->extractCsrf($myOrdersBefore['body']);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminAEmail, $pass);

                // Admin locks client
                $uList = $admin->get('admin.php', ['section' => 'users', 'q' => $clientEmail]);
                $lockPost = $admin->submitForm($uList['body'], 'admin_user_toggle', [], [], false, ['id' => (string)$clientId]);
                Assertions::assertRedirectTo('admin.php?section=users', $lockPost);
                Assertions::assertSame(0, (int)$db->scalar('SELECT status FROM users WHERE id = ?', [$clientId]));

                // Admin still views order_detail and user_detail
                $ordDet = $admin->get('admin.php', ['section' => 'order_detail', 'id' => $oid]);
                Assertions::assertHttpStatus(200, $ordDet);
                Assertions::assertContains($orderCode, $ordDet['body']);

                $usrDet = $admin->get('admin.php', ['section' => 'user_detail', 'id' => $clientId]);
                Assertions::assertHttpStatus(200, $usrDet);
                Assertions::assertContains($clientEmail, $usrDet['body']);

                // Locked client cannot cancel order or log back in
                $cancelTry = $client->postForm('index.php?page=my_orders', [
                    'csrf' => $clientCsrf,
                    'action' => 'cancel_order',
                    'order_id' => (string)$oid,
                ]);
                Assertions::assertRedirectTo('index.php?page=login', $cancelTry);
                Assertions::assertSame('pending', $db->scalar('SELECT order_status FROM orders WHERE id = ?', [$oid]));

                $loginTry = $client->login($clientEmail, $pass);
                Assertions::assertHttpStatus(200, $loginTry);
                Assertions::assertErrorBanner($loginTry, 'Email hoặc mật khẩu không chính xác.');

                // Admin cannot lock or delete self or another admin
                $admCsrf = $admin->extractCsrf($uList['body']);
                foreach ([$adminAId, $adminBId] as $protectedId) {
                    $toggleAdmin = $admin->postForm('admin.php?section=users', [
                        'csrf' => $admCsrf,
                        'action' => 'admin_user_toggle',
                        'id' => (string)$protectedId,
                    ]);
                    Assertions::assertHttpStatus(200, $toggleAdmin);
                    Assertions::assertErrorBanner($toggleAdmin);
                    Assertions::assertSame(1, (int)$db->scalar('SELECT status FROM users WHERE id = ?', [$protectedId]));

                    $delAdmin = $admin->postForm('admin.php?section=users', [
                        'csrf' => $admCsrf,
                        'action' => 'admin_user_delete',
                        'id' => (string)$protectedId,
                    ]);
                    Assertions::assertHttpStatus(200, $delAdmin);
                    Assertions::assertErrorBanner($delAdmin);
                    Assertions::assertDbRow($db->pdo(), 'SELECT id FROM users WHERE id = ?', [$protectedId]);
                }
            } finally {
                $db->cleanup();
            }
        }
    );
};
