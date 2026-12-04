<?php
declare(strict_types=1);

return static function (TestRegistry $registry): void {
    // ------------------------------------------------------------------
    // Feature: products (Tier 2)
    // ------------------------------------------------------------------

    $registry->register(
        'PROD-T2-01',
        2,
        'products',
        'Product name UTF-8 length boundaries (2, 3, 200, 201 chars)',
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

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($email, $pass);

                $base = [
                    'vendor_id' => (string)$vid,
                    'category_id' => (string)$cid,
                    'material_id' => (string)$mid,
                    'price' => '100000',
                    'stock' => '10',
                    'dimensions' => '10x10x10',
                ];

                // Invalid: 2 chars & 201 UTF-8 chars
                foreach (['AB', str_repeat('ế', 201)] as $badName) {
                    $fp = $admin->get('admin.php', ['section' => 'product_edit']);
                    $res = $admin->submitForm($fp['body'], 'admin_product_save', $base + ['name' => $badName]);
                    Assertions::assertHttpStatus(200, $res);
                    Assertions::assertErrorBanner($res, 'Tên, tồn kho hoặc kích thước không hợp lệ.');
                    Assertions::assertDbMissing($db->pdo(), 'SELECT id FROM products WHERE name = ?', [$badName]);
                }

                // Valid: 3 UTF-8 chars & 200 UTF-8 chars
                foreach (['Mô1', str_repeat('ế', 200)] as $goodName) {
                    $fp = $admin->get('admin.php', ['section' => 'product_edit']);
                    $res = $admin->submitForm($fp['body'], 'admin_product_save', $base + ['name' => $goodName]);
                    Assertions::assertRedirectTo('admin.php?section=products', $res, 'Expected valid UTF-8 length product to save');
                    $row = Assertions::assertDbRow($db->pdo(), 'SELECT id FROM products WHERE name = ?', [$goodName]);
                    $db->trackProduct((int)$row['id']);
                }
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'PROD-T2-02',
        2,
        'products',
        'Product price (999/1000/1e9/1e9+1) and stock (-1/0/100000/100001) BVA',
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

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($email, $pass);

                $base = [
                    'vendor_id' => (string)$vid,
                    'category_id' => (string)$cid,
                    'material_id' => (string)$mid,
                    'dimensions' => '10x10x10',
                ];

                $invalidCases = [
                    ['price' => '999', 'stock' => '5'],
                    ['price' => '1000000001', 'stock' => '5'],
                    ['price' => '10000', 'stock' => '-1'],
                    ['price' => '10000', 'stock' => '100001'],
                ];
                foreach ($invalidCases as $case) {
                    $name = $db->uniq('bva_bad');
                    $fp = $admin->get('admin.php', ['section' => 'product_edit']);
                    $res = $admin->submitForm($fp['body'], 'admin_product_save', $base + $case + ['name' => $name]);
                    Assertions::assertHttpStatus(200, $res);
                    Assertions::assertErrorBanner($res);
                    Assertions::assertDbMissing($db->pdo(), 'SELECT id FROM products WHERE name = ?', [$name]);
                }

                $validCases = [
                    ['price' => '1000', 'stock' => '0'],
                    ['price' => '1000000000', 'stock' => '100000'],
                ];
                foreach ($validCases as $case) {
                    $name = $db->uniq('bva_ok');
                    $fp = $admin->get('admin.php', ['section' => 'product_edit']);
                    $res = $admin->submitForm($fp['body'], 'admin_product_save', $base + $case + ['name' => $name]);
                    Assertions::assertRedirectTo('admin.php?section=products', $res);
                    $row = Assertions::assertDbRow($db->pdo(), 'SELECT id FROM products WHERE name = ?', [$name]);
                    $db->trackProduct((int)$row['id']);
                }
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'PROD-T2-03',
        2,
        'products',
        'ViettelPost shipping bounds (weight 0/1/100000/100001, dims 0/1/300/301, empty)',
        ['PROJECT.md F1/F4'],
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

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($email, $pass);

                $base = [
                    'vendor_id' => (string)$vid,
                    'category_id' => (string)$cid,
                    'material_id' => (string)$mid,
                    'price' => '50000',
                    'stock' => '5',
                    'dimensions' => '10x10x10',
                ];

                $badShipping = [
                    ['shipping_weight_grams' => '0', 'shipping_length_cm' => '10', 'shipping_width_cm' => '10', 'shipping_height_cm' => '10'],
                    ['shipping_weight_grams' => '100001', 'shipping_length_cm' => '10', 'shipping_width_cm' => '10', 'shipping_height_cm' => '10'],
                    ['shipping_weight_grams' => '500', 'shipping_length_cm' => '301', 'shipping_width_cm' => '10', 'shipping_height_cm' => '10'],
                    ['shipping_weight_grams' => '500', 'shipping_length_cm' => '10', 'shipping_width_cm' => '0', 'shipping_height_cm' => '10'],
                ];
                foreach ($badShipping as $ship) {
                    $name = $db->uniq('ship_bad');
                    $fp = $admin->get('admin.php', ['section' => 'product_edit']);
                    $res = $admin->submitForm($fp['body'], 'admin_product_save', $base + $ship + ['name' => $name]);
                    Assertions::assertHttpStatus(200, $res);
                    Assertions::assertErrorBanner($res, 'Giá trị số lượng không hợp lệ.');
                    Assertions::assertDbMissing($db->pdo(), 'SELECT id FROM products WHERE name = ?', [$name]);
                }

                $goodShipping = [
                    ['shipping_weight_grams' => '1', 'shipping_length_cm' => '1', 'shipping_width_cm' => '1', 'shipping_height_cm' => '1'],
                    ['shipping_weight_grams' => '100000', 'shipping_length_cm' => '300', 'shipping_width_cm' => '300', 'shipping_height_cm' => '300'],
                    ['shipping_weight_grams' => '', 'shipping_length_cm' => '', 'shipping_width_cm' => '', 'shipping_height_cm' => ''],
                ];
                foreach ($goodShipping as $idx => $ship) {
                    $name = $db->uniq('ship_ok');
                    $fp = $admin->get('admin.php', ['section' => 'product_edit']);
                    $res = $admin->submitForm($fp['body'], 'admin_product_save', $base + $ship + ['name' => $name]);
                    Assertions::assertRedirectTo('admin.php?section=products', $res);
                    $row = Assertions::assertDbRow($db->pdo(), 'SELECT * FROM products WHERE name = ?', [$name]);
                    $db->trackProduct((int)$row['id']);
                    if ($idx === 2) {
                        Assertions::assertSame(null, $row['shipping_weight_grams']);
                        Assertions::assertSame(null, $row['shipping_length_cm']);
                    }
                }
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'PROD-T2-04',
        2,
        'products',
        'Rejects mismatched vendor/material, unapproved vendor, and inactive category',
        ['ORIGINAL_REQUEST', 'PROJECT.md F4'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $email = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $email, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                $u1 = $db->createUser(['role' => 'vendor', 'status' => 1]);
                $vApprovedA = $db->createVendor($u1, ['status' => 'approved']);
                $matA = $db->createMaterial($vApprovedA);

                $u2 = $db->createUser(['role' => 'vendor', 'status' => 1]);
                $vApprovedB = $db->createVendor($u2, ['status' => 'approved']);
                $matB = $db->createMaterial($vApprovedB);

                $u3 = $db->createUser(['role' => 'client', 'status' => 1]);
                $vPending = $db->createVendor($u3, ['status' => 'pending']);
                $matPending = $db->createMaterial($vPending);

                $catActive = $db->createCategory(['status' => 1]);
                $catHidden = $db->createCategory(['status' => 0]);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($email, $pass);

                $cases = [
                    [
                        'fields' => ['vendor_id' => (string)$vApprovedA, 'category_id' => (string)$catActive, 'material_id' => (string)$matB],
                        'err' => 'Vật liệu không thuộc gian hàng đã chọn.',
                    ],
                    [
                        'fields' => ['vendor_id' => (string)$vPending, 'category_id' => (string)$catActive, 'material_id' => (string)$matPending],
                        'err' => 'Gian hàng chưa được duyệt.',
                    ],
                    [
                        'fields' => ['vendor_id' => (string)$vApprovedA, 'category_id' => (string)$catHidden, 'material_id' => (string)$matA],
                        'err' => 'Danh mục không hợp lệ.',
                    ],
                ];

                foreach ($cases as $c) {
                    $name = $db->uniq('rel_bad');
                    $fp = $admin->get('admin.php', ['section' => 'product_edit']);
                    $res = $admin->submitForm($fp['body'], 'admin_product_save', $c['fields'] + [
                        'name' => $name,
                        'price' => '50000',
                        'stock' => '5',
                        'dimensions' => '10x10x10',
                    ]);
                    Assertions::assertHttpStatus(200, $res);
                    Assertions::assertErrorBanner($res, $c['err']);
                    Assertions::assertDbMissing($db->pdo(), 'SELECT id FROM products WHERE name = ?', [$name]);
                }
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'PROD-T2-05',
        2,
        'products',
        'Image upload negative (invalid bytes, >3MB) and JPEG/WEBP success coverage',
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

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($email, $pass);

                $base = [
                    'vendor_id' => (string)$vid,
                    'category_id' => (string)$cid,
                    'material_id' => (string)$mid,
                    'price' => '90000',
                    'stock' => '5',
                    'dimensions' => '10x10x10',
                ];

                // (a) Invalid image bytes
                $badName = $db->uniq('bad_img');
                $fp1 = $admin->get('admin.php', ['section' => 'product_edit']);
                $r1 = $admin->submitForm($fp1['body'], 'admin_product_save', $base + ['name' => $badName], [
                    'image' => ['filename' => 'fake.jpg', 'mime' => 'image/jpeg', 'bytes' => CgiClient::makeInvalidBytes()],
                ]);
                Assertions::assertHttpStatus(200, $r1);
                Assertions::assertErrorBanner($r1, 'Ảnh phải là JPG/PNG/WEBP hợp lệ.');
                Assertions::assertDbMissing($db->pdo(), 'SELECT id FROM products WHERE name = ?', [$badName]);

                // (b) >3MB file
                $bigName = $db->uniq('big_img');
                $fp2 = $admin->get('admin.php', ['section' => 'product_edit']);
                $r2 = $admin->submitForm($fp2['body'], 'admin_product_save', $base + ['name' => $bigName], [
                    'image' => ['filename' => 'big.png', 'mime' => 'image/png', 'bytes' => str_repeat('A', 3200000)],
                ]);
                Assertions::assertHttpStatus(200, $r2);
                Assertions::assertErrorBanner($r2, 'Ảnh phải nhỏ hơn 3MB.');
                Assertions::assertDbMissing($db->pdo(), 'SELECT id FROM products WHERE name = ?', [$bigName]);

                // (c) Valid JPEG & (d) Valid WEBP
                foreach ([
                    ['jpg', 'image/jpeg', CgiClient::makeJpegBytes()],
                    ['webp', 'image/webp', CgiClient::makeWebpBytes()],
                ] as [$ext, $mime, $bytes]) {
                    $goodName = $db->uniq('img_' . $ext);
                    $fp = $admin->get('admin.php', ['section' => 'product_edit']);
                    $res = $admin->submitForm($fp['body'], 'admin_product_save', $base + ['name' => $goodName], [
                        'image' => ['filename' => "pic.{$ext}", 'mime' => $mime, 'bytes' => $bytes],
                    ]);
                    Assertions::assertRedirectTo('admin.php?section=products', $res);
                    $pRow = Assertions::assertDbRow($db->pdo(), 'SELECT id FROM products WHERE name = ?', [$goodName]);
                    $pid = (int)$pRow['id'];
                    $db->trackProduct($pid);
                    $imgRow = Assertions::assertDbRow($db->pdo(), 'SELECT image_path FROM product_images WHERE product_id = ?', [$pid]);
                    $imgPath = (string)$imgRow['image_path'];
                    $db->trackUpload($imgPath);
                    Assertions::assertMatchesRegex('/^uploads\/products\/[a-f0-9]+\.' . $ext . '$/', $imgPath);
                }
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'PROD-T2-06',
        2,
        'products',
        'Soft-deleted & nonexistent product guards across edit, detail, actions & restore',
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

                $activeId = $db->createProduct($vid, $cid, $mid, ['status' => 'active', 'deleted_at' => null]);
                $deletedId = $db->createProduct($vid, $cid, $mid, ['status' => 'hidden', 'deleted_at' => date('Y-m-d H:i:s')]);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($email, $pass);

                foreach ([$deletedId, 999999999] as $badId) {
                    Assertions::assertHttpStatus(404, $admin->get('admin.php', ['section' => 'product_edit', 'id' => $badId]));
                    Assertions::assertHttpStatus(404, $admin->get('admin.php', ['section' => 'product_detail', 'id' => $badId]));
                }

                $list = $admin->get('admin.php', ['section' => 'products']);
                $csrf = $admin->extractCsrf($list['body']);

                foreach (['admin_product_approve', 'admin_product_hide', 'admin_product_delete'] as $act) {
                    $r = $admin->postForm('admin.php?section=products', [
                        'csrf' => $csrf,
                        'action' => $act,
                        'id' => (string)$deletedId,
                    ]);
                    Assertions::assertHttpStatus(200, $r);
                    Assertions::assertErrorBanner($r, 'Không tìm thấy sản phẩm');
                }

                $restoreActive = $admin->postForm('admin.php?section=products', [
                    'csrf' => $csrf,
                    'action' => 'admin_product_restore',
                    'id' => (string)$activeId,
                ]);
                Assertions::assertHttpStatus(200, $restoreActive);
                Assertions::assertErrorBanner($restoreActive);
                Assertions::assertNotContains('Thao tác sản phẩm không hợp lệ.', $restoreActive['body']);
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'PROD-T2-07',
        2,
        'products',
        'Vendor product_form cannot forge status=active or another vendor_id',
        ['PROJECT.md F4'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'VendorPass123!';
                $vEmail1 = $db->uniq('v1') . '@e2e.test';
                $vUid1 = $db->createUser(['email' => $vEmail1, 'plain_password' => $pass, 'role' => 'vendor', 'status' => 1]);
                $vid1 = $db->createVendor($vUid1, ['status' => 'approved']);
                $mat1 = $db->createMaterial($vid1);

                $vUid2 = $db->createUser(['role' => 'vendor', 'status' => 1]);
                $vid2 = $db->createVendor($vUid2, ['status' => 'approved']);

                $cid = $db->createCategory(['status' => 1]);

                /** @var CgiClient $vendor */
                $vendor = ($ctx['cgi'])();
                $vendor->loginAndFollow($vEmail1, $pass);

                $vp = $vendor->get('index.php', ['page' => 'vendor_product_edit']);
                Assertions::assertHttpStatus(200, $vp);
                Assertions::assertNotContains('name="status"', $vp['body'], 'Vendor product form must not expose admin status select');

                $prodName = $db->uniq('v_forged');
                $post = $vendor->submitForm($vp['body'], 'vendor_product_save', [
                    'name' => $prodName,
                    'price' => '120000',
                    'stock' => '5',
                    'category_id' => (string)$cid,
                    'material_id' => (string)$mat1,
                    'dimensions' => '10x10x10',
                    'status' => 'active',
                    'vendor_id' => (string)$vid2,
                ]);
                Assertions::assertRedirectTo('index.php?page=vendor_products', $post);

                $row = Assertions::assertDbRow($db->pdo(), 'SELECT id, vendor_id, status FROM products WHERE name = ?', [$prodName]);
                $db->trackProduct((int)$row['id']);
                Assertions::assertSame($vid1, (int)$row['vendor_id'], 'Vendor must not be able to assign product to another vendor');
                Assertions::assertSame('pending', (string)$row['status'], 'Vendor save must enforce pending status');
            } finally {
                $db->cleanup();
            }
        }
    );

    // ------------------------------------------------------------------
    // Feature: categories (Tier 2)
    // ------------------------------------------------------------------

    $registry->register(
        'CAT-T2-01',
        2,
        'categories',
        'Category name UTF-8 utf8_len boundaries (2, 3, 120, 121 chars)',
        ['PROJECT.md F1/F5'],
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

                foreach (['Áo', str_repeat('ế', 121)] as $badName) {
                    $slug = $db->slug('cat-bad');
                    $p = $admin->get('admin.php', ['section' => 'categories']);
                    $res = $admin->submitForm($p['body'], 'admin_category_save', [
                        'id' => '0',
                        'name' => $badName,
                        'slug' => $slug,
                    ]);
                    Assertions::assertHttpStatus(200, $res);
                    Assertions::assertErrorBanner($res);
                    Assertions::assertDbMissing($db->pdo(), 'SELECT id FROM categories WHERE slug = ?', [$slug]);
                }

                foreach (['Áo3', str_repeat('ế', 120)] as $goodName) {
                    $slug = $db->slug('cat-ok');
                    $p = $admin->get('admin.php', ['section' => 'categories']);
                    $res = $admin->submitForm($p['body'], 'admin_category_save', [
                        'id' => '0',
                        'name' => $goodName,
                        'slug' => $slug,
                    ]);
                    Assertions::assertRedirectTo('admin.php?section=categories', $res);
                    $row = Assertions::assertDbRow($db->pdo(), 'SELECT id FROM categories WHERE slug = ?', [$slug]);
                    $db->trackCategory((int)$row['id']);
                }
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'CAT-T2-02',
        2,
        'categories',
        'Category slug regex & length validation rejects invalid formats',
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

                $invalidSlugs = [
                    'Abc-Slug',
                    'my slug',
                    'my_slug',
                    'mô-hình',
                    'ab',
                    str_repeat('a', 151),
                ];

                foreach ($invalidSlugs as $badSlug) {
                    $name = $db->uniq('BadSlugCat');
                    $p = $admin->get('admin.php', ['section' => 'categories']);
                    $res = $admin->submitForm($p['body'], 'admin_category_save', [
                        'id' => '0',
                        'name' => $name,
                        'slug' => $badSlug,
                    ]);
                    Assertions::assertHttpStatus(200, $res, "Invalid slug={$badSlug}");
                    Assertions::assertErrorBanner($res, 'Tên danh mục hoặc slug không hợp lệ');
                    Assertions::assertDbMissing($db->pdo(), 'SELECT id FROM categories WHERE name = ?', [$name]);
                }
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'CAT-T2-03',
        2,
        'categories',
        'Duplicate slug rejected cleanly on category create and update',
        ['ORIGINAL_REQUEST', 'PROJECT.md F5'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $email = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $email, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                $slugA = $db->slug('dup-a');
                $slugB = $db->slug('dup-b');
                $db->createCategory(['name' => $db->uniq('CatA'), 'slug' => $slugA]);
                $idB = $db->createCategory(['name' => $db->uniq('CatB'), 'slug' => $slugB]);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($email, $pass);

                // Create with duplicate slugA
                $p1 = $admin->get('admin.php', ['section' => 'categories']);
                $r1 = $admin->submitForm($p1['body'], 'admin_category_save', [
                    'id' => '0',
                    'name' => $db->uniq('CatDupNew'),
                    'slug' => $slugA,
                ]);
                Assertions::assertHttpStatus(200, $r1);
                Assertions::assertErrorBanner($r1);

                // Update B to slugA
                $p2 = $admin->get('admin.php', ['section' => 'categories', 'id' => $idB]);
                $r2 = $admin->submitForm($p2['body'], 'admin_category_save', [
                    'id' => (string)$idB,
                    'name' => $db->uniq('CatBUpd'),
                    'slug' => $slugA,
                ]);
                Assertions::assertHttpStatus(200, $r2);
                Assertions::assertErrorBanner($r2);
                Assertions::assertSame($slugB, $db->scalar('SELECT slug FROM categories WHERE id = ?', [$idB]));
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'CAT-T2-04',
        2,
        'categories',
        'Guarded delete blocked when active OR soft-deleted product references category',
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
                $mid = $db->createMaterial($vid);

                $catActiveProd = $db->createCategory(['name' => $db->uniq('CatActiveProd')]);
                $db->createProduct($vid, $catActiveProd, $mid, ['status' => 'active']);

                $catDeletedProd = $db->createCategory(['name' => $db->uniq('CatSoftDelProd')]);
                $db->createProduct($vid, $catDeletedProd, $mid, ['status' => 'hidden', 'deleted_at' => date('Y-m-d H:i:s')]);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($email, $pass);

                $p = $admin->get('admin.php', ['section' => 'categories']);
                $csrf = $admin->extractCsrf($p['body']);

                foreach ([$catActiveProd, $catDeletedProd] as $cid) {
                    $res = $admin->postForm('admin.php?section=categories', [
                        'csrf' => $csrf,
                        'action' => 'admin_category_delete',
                        'id' => (string)$cid,
                    ]);
                    Assertions::assertHttpStatus(200, $res);
                    Assertions::assertErrorBanner($res);
                    Assertions::assertNotContains('Thao tác quản trị không hợp lệ.', $res['body']);
                    Assertions::assertDbRow($db->pdo(), 'SELECT id FROM categories WHERE id = ?', [$cid]);
                }
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'CAT-T2-05',
        2,
        'categories',
        'Nonexistent category ID guards across detail, save, toggle & delete',
        ['PROJECT.md F5'],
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

                Assertions::assertHttpStatus(404, $admin->get('admin.php', ['section' => 'category_detail', 'id' => 999999999]));

                $p = $admin->get('admin.php', ['section' => 'categories']);
                $csrf = $admin->extractCsrf($p['body']);

                $saveRes = $admin->postForm('admin.php?section=categories', [
                    'csrf' => $csrf,
                    'action' => 'admin_category_save',
                    'id' => '999999999',
                    'name' => $db->uniq('GhostCat'),
                    'slug' => $db->slug('ghost-cat'),
                ]);
                Assertions::assertHttpStatus(200, $saveRes);
                Assertions::assertErrorBanner($saveRes);

                $toggleRes = $admin->postForm('admin.php?section=categories', [
                    'csrf' => $csrf,
                    'action' => 'admin_category_toggle',
                    'id' => '999999999',
                ]);
                Assertions::assertHttpStatus(200, $toggleRes);
                Assertions::assertErrorBanner($toggleRes);

                $delRes = $admin->postForm('admin.php?section=categories', [
                    'csrf' => $csrf,
                    'action' => 'admin_category_delete',
                    'id' => '999999999',
                ]);
                Assertions::assertHttpStatus(200, $delRes);
                Assertions::assertErrorBanner($delRes);
                Assertions::assertNotContains('Thao tác quản trị không hợp lệ.', $delRes['body']);
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'CAT-T2-06',
        2,
        'categories',
        'Category filter (?q=, ?status=active|hidden) & non-deleted product count accuracy',
        ['PROJECT.md F2/F5'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'AdminPass123!';
                $email = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $email, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);
                $vUid = $db->createUser(['role' => 'vendor', 'status' => 1]);
                $vid = $db->createVendor($vUid, ['status' => 'approved']);
                $mid = $db->createMaterial($vid);

                $tag = $db->prefix();
                $activeCatName = $tag . 'ActiveCat';
                $hiddenCatName = $tag . 'HiddenCat';
                $cActive = $db->createCategory(['name' => $activeCatName, 'status' => 1]);
                $db->createCategory(['name' => $hiddenCatName, 'status' => 0]);

                // 2 non-deleted + 1 soft-deleted product
                $db->createProduct($vid, $cActive, $mid, ['status' => 'active']);
                $db->createProduct($vid, $cActive, $mid, ['status' => 'pending']);
                $db->createProduct($vid, $cActive, $mid, ['status' => 'hidden', 'deleted_at' => date('Y-m-d H:i:s')]);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($email, $pass);

                $resActive = $admin->get('admin.php', ['section' => 'categories', 'q' => $tag, 'status' => 'active']);
                Assertions::assertHttpStatus(200, $resActive);
                Assertions::assertContains($activeCatName, $resActive['body']);
                Assertions::assertNotContains($hiddenCatName, $resActive['body']);
                Assertions::assertContains('2 sản phẩm', $resActive['body']);

                $resHidden = $admin->get('admin.php', ['section' => 'categories', 'q' => $tag, 'status' => 'hidden']);
                Assertions::assertHttpStatus(200, $resHidden);
                Assertions::assertContains($hiddenCatName, $resHidden['body']);
                Assertions::assertNotContains($activeCatName, $resHidden['body']);
            } finally {
                $db->cleanup();
            }
        }
    );
};
