<?php
declare(strict_types=1);

return static function (TestRegistry $registry): void {
    // ------------------------------------------------------------------
    // Feature: products (Tier 1)
    // ------------------------------------------------------------------

    $registry->register(
        'PROD-T1-01',
        1,
        'products',
        'Admin create product with GD PNG image & ViettelPost shipping specs',
        ['ORIGINAL_REQUEST', 'PROJECT.md F4'],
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

                $prodName = $db->uniq('prod_png');

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($email, $pass);

                $formPage = $admin->get('admin.php', ['section' => 'product_edit']);
                Assertions::assertHttpStatus(200, $formPage);
                $form = $admin->findForm($formPage['body'], 'admin_product_save');

                $overrides = [
                    'vendor_id' => (string)$vid,
                    'category_id' => (string)$cid,
                    'material_id' => (string)$mid,
                    'name' => $prodName,
                    'price' => '150000',
                    'stock' => '12',
                    'dimensions' => '10x10x10',
                    'shipping_weight_grams' => '500',
                    'shipping_length_cm' => '20',
                    'shipping_width_cm' => '15',
                    'shipping_height_cm' => '10',
                ];
                if (in_array('status', $form['all_field_names'], true)) {
                    $overrides['status'] = 'active';
                }

                $post = $admin->submitParsedForm(
                    $form,
                    'admin_product_save',
                    $overrides,
                    ['image' => ['filename' => 'sample.png', 'mime' => 'image/png', 'bytes' => CgiClient::makePngBytes()]]
                );
                Assertions::assertRedirectTo('admin.php?section=products', $post);
                $list = $admin->followRedirects($post);
                Assertions::assertHttpStatus(200, $list);
                Assertions::assertFlashSuccess($list, 'Đã lưu sản phẩm.');

                $row = Assertions::assertDbRow($db->pdo(), 'SELECT * FROM products WHERE name = ?', [$prodName]);
                $pid = (int)$row['id'];
                $db->trackProduct($pid);
                Assertions::assertSame('active', (string)$row['status']);
                Assertions::assertSame(500, (int)$row['shipping_weight_grams']);
                Assertions::assertSame(20, (int)$row['shipping_length_cm']);
                Assertions::assertSame(15, (int)$row['shipping_width_cm']);
                Assertions::assertSame(10, (int)$row['shipping_height_cm']);

                $imgRow = Assertions::assertDbRow($db->pdo(), 'SELECT * FROM product_images WHERE product_id = ?', [$pid]);
                $imgPath = (string)$imgRow['image_path'];
                $db->trackUpload($imgPath);
                Assertions::assertMatchesRegex('/^uploads\/products\/[a-f0-9]+\.png$/', $imgPath);
                Assertions::assertTrue(
                    is_file($ctx['project_root'] . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $imgPath)),
                    "Uploaded PNG file missing on disk: {$imgPath}"
                );

                // Verify visible on public catalog
                /** @var CgiClient $guest */
                $guest = ($ctx['cgi'])();
                $catalog = $guest->get('index.php', ['page' => 'catalog', 'q' => $prodName]);
                Assertions::assertHttpStatus(200, $catalog);
                Assertions::assertContains($prodName, $catalog['body']);
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'PROD-T1-02',
        1,
        'products',
        'Admin edit product updates $adminMode status (hidden) & clears optional shipping',
        ['PROJECT.md F4'],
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
                $pid = $db->createProduct($vid, $cid, $mid, [
                    'status' => 'pending',
                    'shipping_weight_grams' => 500,
                    'shipping_length_cm' => 20,
                    'shipping_width_cm' => 15,
                    'shipping_height_cm' => 10,
                ]);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($email, $pass);

                $editPage = $admin->get('admin.php', ['section' => 'product_edit', 'id' => $pid]);
                Assertions::assertHttpStatus(200, $editPage);
                $form = $admin->findForm($editPage['body'], 'admin_product_save');
                Assertions::assertTrue(
                    in_array('status', $form['all_field_names'], true),
                    'Admin product_edit form must include <select name="status"> ($adminMode)'
                );

                $newName = $db->uniq('prod_upd');
                $post = $admin->submitParsedForm($form, 'admin_product_save', [
                    'name' => $newName,
                    'price' => '200000',
                    'shipping_weight_grams' => '',
                    'status' => 'hidden',
                ]);
                Assertions::assertRedirectTo('admin.php?section=products', $post);

                $updated = Assertions::assertDbRow($db->pdo(), 'SELECT * FROM products WHERE id = ?', [$pid]);
                Assertions::assertSame($newName, (string)$updated['name']);
                Assertions::assertSame(200000, (int)round((float)$updated['price']));
                Assertions::assertSame(null, $updated['shipping_weight_grams']);
                Assertions::assertSame('hidden', (string)$updated['status']);

                /** @var CgiClient $guest */
                $guest = ($ctx['cgi'])();
                $storeDetail = $guest->get('index.php', ['page' => 'product', 'id' => $pid]);
                Assertions::assertHttpStatus(404, $storeDetail);
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'PROD-T1-03',
        1,
        'products',
        'Inspect admin product_detail view',
        ['PROJECT.md F4'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $email = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $email, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);
                $vUid = $db->createUser(['role' => 'vendor', 'status' => 1]);
                $shopName = $db->uniq('shop');
                $vid = $db->createVendor($vUid, ['shop_name' => $shopName, 'status' => 'approved']);
                $catName = $db->uniq('cat');
                $cid = $db->createCategory(['name' => $catName, 'status' => 1]);
                $matName = $db->uniq('mat');
                $mid = $db->createMaterial($vid, ['name' => $matName]);
                $prodName = $db->uniq('prod_detail');
                $pid = $db->createProduct($vid, $cid, $mid, [
                    'name' => $prodName,
                    'price' => 345000,
                    'stock' => 27,
                    'dimensions' => '180x120x90 mm',
                    'shipping_weight_grams' => 650,
                    'shipping_length_cm' => 25,
                    'shipping_width_cm' => 18,
                    'shipping_height_cm' => 12,
                ]);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($email, $pass);

                $res = $admin->get('admin.php', ['section' => 'product_detail', 'id' => $pid]);
                Assertions::assertHttpStatus(200, $res);
                Assertions::assertContains($prodName, $res['body']);
                Assertions::assertContains($shopName, $res['body']);
                Assertions::assertContains($catName, $res['body']);
                Assertions::assertContains($matName, $res['body']);
                Assertions::assertContains('345.000', $res['body']);
                Assertions::assertContains('27', $res['body']);
                Assertions::assertContains('650', $res['body']);
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'PROD-T1-04',
        1,
        'products',
        'Approve (pending -> active) and Hide (active -> hidden) product actions',
        ['ORIGINAL_REQUEST', 'PROJECT.md F4'],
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
                $prodName = $db->uniq('prod_toggle');
                $pid = $db->createProduct($vid, $cid, $mid, ['name' => $prodName, 'status' => 'pending']);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($email, $pass);
                /** @var CgiClient $guest */
                $guest = ($ctx['cgi'])();

                $list1 = $admin->get('admin.php', ['section' => 'products', 'q' => $prodName]);
                $approvePost = $admin->submitForm($list1['body'], 'admin_product_approve', [], [], false, ['id' => (string)$pid]);
                Assertions::assertRedirectTo('admin.php?section=products', $approvePost);
                $list2 = $admin->followRedirects($approvePost);
                Assertions::assertFlashSuccess($list2, 'Đã cập nhật trạng thái sản phẩm.');
                Assertions::assertSame('active', $db->scalar('SELECT status FROM products WHERE id = ?', [$pid]));

                $catRes1 = $guest->get('index.php', ['page' => 'catalog', 'q' => $prodName]);
                Assertions::assertContains($prodName, $catRes1['body']);

                $list3 = $admin->get('admin.php', ['section' => 'products', 'q' => $prodName]);
                $hidePost = $admin->submitForm($list3['body'], 'admin_product_hide', [], [], false, ['id' => (string)$pid]);
                Assertions::assertRedirectTo('admin.php?section=products', $hidePost);
                $list4 = $admin->followRedirects($hidePost);
                Assertions::assertFlashSuccess($list4, 'Đã cập nhật trạng thái sản phẩm.');
                Assertions::assertSame('hidden', $db->scalar('SELECT status FROM products WHERE id = ?', [$pid]));

                $catRes2 = $guest->get('index.php', ['page' => 'catalog', 'q' => $prodName]);
                Assertions::assertNotContains($prodName, $catRes2['body']);
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'PROD-T1-05',
        1,
        'products',
        'Soft-delete product preserves order_items & hides from storefront',
        ['ORIGINAL_REQUEST', 'PROJECT.md F4'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $email = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $email, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);
                $vUid = $db->createUser(['role' => 'vendor', 'status' => 1]);
                $vid = $db->createVendor($vUid, ['status' => 'approved']);
                $buyerId = $db->createUser(['role' => 'client', 'status' => 1]);
                $cid = $db->createCategory(['status' => 1]);
                $mid = $db->createMaterial($vid);
                $prodName = $db->uniq('prod_del');
                $pid = $db->createProduct($vid, $cid, $mid, ['name' => $prodName, 'status' => 'active']);
                $oid = $db->createOrder($buyerId, $vid, ['order_status' => 'completed']);
                $oiId = $db->createOrderItem($oid, $pid, ['quantity' => 2, 'unit_price' => 150000]);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($email, $pass);

                $list = $admin->get('admin.php', ['section' => 'products', 'q' => $prodName]);
                $delPost = $admin->submitForm($list['body'], 'admin_product_delete', [], [], false, ['id' => (string)$pid]);
                Assertions::assertRedirectTo('admin.php?section=products', $delPost);
                $after = $admin->followRedirects($delPost);
                Assertions::assertFlashSuccess($after, 'Đã xóa mềm sản phẩm. Dữ liệu đơn hàng được giữ lại.');

                $row = Assertions::assertDbRow($db->pdo(), 'SELECT status, deleted_at FROM products WHERE id = ?', [$pid]);
                Assertions::assertTrue($row['deleted_at'] !== null, 'Expected deleted_at to be populated');
                Assertions::assertSame('hidden', (string)$row['status']);
                Assertions::assertDbRow($db->pdo(), 'SELECT id, product_id FROM order_items WHERE id = ? AND product_id = ?', [$oiId, $pid]);

                /** @var CgiClient $guest */
                $guest = ($ctx['cgi'])();
                $store = $guest->get('index.php', ['page' => 'product', 'id' => $pid]);
                Assertions::assertHttpStatus(404, $store);
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'PROD-T1-06',
        1,
        'products',
        'Trash filter (&trash=1) & admin_product_restore recovers soft-deleted product',
        ['PROJECT.md F4'],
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
                $prodName = $db->uniq('prod_trash');
                $pid = $db->createProduct($vid, $cid, $mid, [
                    'name' => $prodName,
                    'status' => 'hidden',
                    'deleted_at' => date('Y-m-d H:i:s'),
                ]);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($email, $pass);

                $trashList = $admin->get('admin.php', ['section' => 'products', 'q' => $prodName, 'trash' => '1']);
                Assertions::assertHttpStatus(200, $trashList);
                Assertions::assertContains($prodName, $trashList['body']);

                $restorePost = $admin->submitForm($trashList['body'], 'admin_product_restore', [], [], false, ['id' => (string)$pid]);
                Assertions::assertRedirectTo('admin.php?section=products', $restorePost);
                $after = $admin->followRedirects($restorePost);
                Assertions::assertFlashSuccess($after);

                $row = Assertions::assertDbRow($db->pdo(), 'SELECT deleted_at FROM products WHERE id = ?', [$pid]);
                Assertions::assertSame(null, $row['deleted_at'], 'Expected deleted_at to be cleared on restore');

                $trashAfter = $admin->get('admin.php', ['section' => 'products', 'q' => $prodName, 'trash' => '1']);
                Assertions::assertNotContains($prodName, $trashAfter['body']);

                $mainList = $admin->get('admin.php', ['section' => 'products', 'q' => $prodName]);
                Assertions::assertContains($prodName, $mainList['body']);
            } finally {
                $db->cleanup();
            }
        }
    );

    // ------------------------------------------------------------------
    // Feature: categories (Tier 1)
    // ------------------------------------------------------------------

    $registry->register(
        'CAT-T1-01',
        1,
        'categories',
        'Create category & verify storefront catalog dropdown visibility',
        ['ORIGINAL_REQUEST', 'PROJECT.md F5'],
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

                $catName = $db->uniq('Mô hình E2E');
                $catSlug = $db->slug('cat-new');
                $page = $admin->get('admin.php', ['section' => 'categories']);
                Assertions::assertHttpStatus(200, $page);

                $post = $admin->submitForm($page['body'], 'admin_category_save', [
                    'id' => '0',
                    'name' => $catName,
                    'slug' => $catSlug,
                    'description' => 'Mô tả danh mục thử nghiệm E2E',
                ]);
                Assertions::assertRedirectTo('admin.php?section=categories', $post);
                $after = $admin->followRedirects($post);
                Assertions::assertFlashSuccess($after, 'Đã lưu danh mục.');

                $row = Assertions::assertDbRow($db->pdo(), 'SELECT * FROM categories WHERE slug = ?', [$catSlug]);
                $db->trackCategory((int)$row['id']);
                Assertions::assertSame($catName, (string)$row['name']);
                Assertions::assertSame(1, (int)$row['status']);

                /** @var CgiClient $guest */
                $guest = ($ctx['cgi'])();
                $catalog = $guest->get('index.php', ['page' => 'catalog']);
                Assertions::assertHttpStatus(200, $catalog);
                Assertions::assertContains($catName, $catalog['body']);
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'CAT-T1-02',
        1,
        'categories',
        'Edit category via ?section=categories&id=<id> prefill & update',
        ['ORIGINAL_REQUEST', 'PROJECT.md F5'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $email = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $email, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);
                $oldName = $db->uniq('OldCat');
                $oldSlug = $db->slug('old-cat');
                $cid = $db->createCategory(['name' => $oldName, 'slug' => $oldSlug, 'description' => 'Desc 1']);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($email, $pass);

                $editPage = $admin->get('admin.php', ['section' => 'categories', 'id' => $cid]);
                Assertions::assertHttpStatus(200, $editPage);
                $form = $admin->findForm($editPage['body'], 'admin_category_save');
                Assertions::assertSame((string)$cid, (string)($form['fields']['id'] ?? ''));
                Assertions::assertSame($oldName, (string)($form['fields']['name'] ?? ''));
                Assertions::assertSame($oldSlug, (string)($form['fields']['slug'] ?? ''));

                $newName = $db->uniq('NewCat');
                $newSlug = $db->slug('new-cat');
                $post = $admin->submitParsedForm($form, 'admin_category_save', [
                    'name' => $newName,
                    'slug' => $newSlug,
                    'description' => 'Mô tả đã cập nhật',
                ]);
                Assertions::assertRedirectTo('admin.php?section=categories', $post);
                $after = $admin->followRedirects($post);
                Assertions::assertFlashSuccess($after, 'Đã lưu danh mục.');

                $row = Assertions::assertDbRow($db->pdo(), 'SELECT * FROM categories WHERE id = ?', [$cid]);
                Assertions::assertSame($newName, (string)$row['name']);
                Assertions::assertSame($newSlug, (string)$row['slug']);
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'CAT-T1-03',
        1,
        'categories',
        'Toggle category visibility (1 <-> 0) hides/restores storefront products',
        ['ORIGINAL_REQUEST', 'PROJECT.md F5'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $email = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $email, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);
                $vUid = $db->createUser(['role' => 'vendor', 'status' => 1]);
                $vid = $db->createVendor($vUid, ['status' => 'approved']);
                $catName = $db->uniq('VisCat');
                $cid = $db->createCategory(['name' => $catName, 'status' => 1]);
                $mid = $db->createMaterial($vid);
                $prodName = $db->uniq('VisProd');
                $db->createProduct($vid, $cid, $mid, ['name' => $prodName, 'status' => 'active']);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($email, $pass);
                /** @var CgiClient $guest */
                $guest = ($ctx['cgi'])();

                $list1 = $admin->get('admin.php', ['section' => 'categories', 'q' => $catName]);
                $postHide = $admin->submitForm($list1['body'], 'admin_category_toggle', [], [], false, ['id' => (string)$cid]);
                Assertions::assertRedirectTo('admin.php?section=categories', $postHide);
                $afterHide = $admin->followRedirects($postHide);
                Assertions::assertFlashSuccess($afterHide, 'Đã cập nhật hiển thị danh mục.');
                Assertions::assertSame(0, (int)$db->scalar('SELECT status FROM categories WHERE id = ?', [$cid]));

                $catHidden = $guest->get('index.php', ['page' => 'catalog', 'q' => $prodName]);
                Assertions::assertNotContains($prodName, $catHidden['body']);
                Assertions::assertNotContains($catName, $catHidden['body']);

                $list2 = $admin->get('admin.php', ['section' => 'categories', 'q' => $catName]);
                $postShow = $admin->submitForm($list2['body'], 'admin_category_toggle', [], [], false, ['id' => (string)$cid]);
                Assertions::assertRedirectTo('admin.php?section=categories', $postShow);
                Assertions::assertSame(1, (int)$db->scalar('SELECT status FROM categories WHERE id = ?', [$cid]));

                $catShown = $guest->get('index.php', ['page' => 'catalog', 'q' => $prodName]);
                Assertions::assertContains($prodName, $catShown['body']);
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'CAT-T1-04',
        1,
        'categories',
        'Inspect category_detail page with metadata & linked products',
        ['PROJECT.md F5'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $email = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $email, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);
                $vUid = $db->createUser(['role' => 'vendor', 'status' => 1]);
                $vid = $db->createVendor($vUid, ['status' => 'approved']);
                $catName = $db->uniq('DetCat');
                $catSlug = $db->slug('det-cat');
                $cid = $db->createCategory(['name' => $catName, 'slug' => $catSlug, 'status' => 1]);
                $mid = $db->createMaterial($vid);
                $prodName = $db->uniq('DetCatProd');
                $db->createProduct($vid, $cid, $mid, ['name' => $prodName, 'status' => 'active']);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($email, $pass);

                $res = $admin->get('admin.php', ['section' => 'category_detail', 'id' => $cid]);
                Assertions::assertHttpStatus(200, $res);
                Assertions::assertContains($catName, $res['body']);
                Assertions::assertContains($catSlug, $res['body']);
                Assertions::assertContains('Hiển thị', $res['body']);
                Assertions::assertContains($prodName, $res['body']);
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'CAT-T1-05',
        1,
        'categories',
        'Guarded delete of unused category removes row cleanly',
        ['PROJECT.md F5'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $email = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $email, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);
                $catName = $db->uniq('UnusedCat');
                $cid = $db->createCategory(['name' => $catName]);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($email, $pass);

                $list = $admin->get('admin.php', ['section' => 'categories', 'q' => $catName]);
                Assertions::assertHttpStatus(200, $list);
                $delPost = $admin->submitForm($list['body'], 'admin_category_delete', [], [], false, ['id' => (string)$cid]);
                Assertions::assertRedirectTo('admin.php?section=categories', $delPost);
                $after = $admin->followRedirects($delPost);
                Assertions::assertFlashSuccess($after);
                Assertions::assertDbMissing($db->pdo(), 'SELECT id FROM categories WHERE id = ?', [$cid]);
            } finally {
                $db->cleanup();
            }
        }
    );
};
