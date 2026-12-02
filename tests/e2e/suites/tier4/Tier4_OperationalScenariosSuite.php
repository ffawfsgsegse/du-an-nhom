<?php
declare(strict_types=1);

return static function (TestRegistry $registry): void {
    // ------------------------------------------------------------------
    // Tier 4 — Real-World Operational Scenarios (6)
    // ------------------------------------------------------------------

    $extractSepayKey = static function (string $projectRoot): string {
        $configured = getenv('SEPAY_WEBHOOK_API_KEY');
        if (is_string($configured) && $configured !== '') {
            return $configured;
        }

        $configFile = rtrim($projectRoot, '/\\') . DIRECTORY_SEPARATOR . 'config.php';
        if (!is_file($configFile)) {
            throw new \RuntimeException('config.php not found for SePay key extraction.');
        }
        $src = file_get_contents($configFile);
        if (!is_string($src)) {
            throw new \RuntimeException('Unable to read config.php.');
        }
        $tokens = token_get_all($src);
        $count = count($tokens);
        $nextSig = static function (int $start) use ($tokens, $count): ?int {
            for ($i = $start; $i < $count; $i++) {
                if (is_array($tokens[$i]) && in_array($tokens[$i][0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                    continue;
                }
                return $i;
            }
            return null;
        };
        $unquote = static function (string $lit): string {
            if (strlen($lit) < 2) {
                return $lit;
            }
            $inner = substr($lit, 1, -1);
            return $lit[0] === "'" ? str_replace(["\\'", '\\\\'], ["'", '\\'], $inner) : stripcslashes($inner);
        };

        for ($i = 0; $i < $count; $i++) {
            $tok = $tokens[$i];
            if (is_array($tok) && $tok[0] === T_CONST) {
                $j = $nextSig($i + 1);
                if ($j !== null && is_array($tokens[$j]) && $tokens[$j][0] === T_STRING && $tokens[$j][1] === 'SEPAY_WEBHOOK_API_KEY') {
                    $eq = $nextSig($j + 1);
                    $v = $eq !== null && $tokens[$eq] === '=' ? $nextSig($eq + 1) : null;
                    if ($v !== null && is_array($tokens[$v]) && $tokens[$v][0] === T_CONSTANT_ENCAPSED_STRING) {
                        return $unquote($tokens[$v][1]);
                    }
                }
            }
            if (is_array($tok) && $tok[0] === T_STRING && strtolower($tok[1]) === 'define') {
                $lp = $nextSig($i + 1);
                $k = $lp !== null && $tokens[$lp] === '(' ? $nextSig($lp + 1) : null;
                $comma = $k !== null ? $nextSig($k + 1) : null;
                $v = $comma !== null && $tokens[$comma] === ',' ? $nextSig($comma + 1) : null;
                if ($k !== null && $v !== null
                    && is_array($tokens[$k]) && $tokens[$k][0] === T_CONSTANT_ENCAPSED_STRING
                    && is_array($tokens[$v]) && $tokens[$v][0] === T_CONSTANT_ENCAPSED_STRING
                    && $unquote($tokens[$k][1]) === 'SEPAY_WEBHOOK_API_KEY') {
                    return $unquote($tokens[$v][1]);
                }
            }
        }
        throw new \RuntimeException('SEPAY_WEBHOOK_API_KEY not found in config.php.');
    };

    $registry->register(
        'SCEN-T4-01',
        4,
        'scenario',
        'Vendor Onboarding -> Material & Product Review -> Buyer Purchase -> Soft-Delete & Restore -> Order History Preserved',
        ['ORIGINAL_REQUEST', 'PROJECT.md F4/F6/F8', 'TEST_INFRA.md Scenario 1'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'ScenPass123!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);
                $catId = $db->createCategory(['status' => 1]);

                // 1. Client registers & applies to become vendor
                $sellerEmail = $db->uniq('onboard') . '@e2e.test';
                $sellerName = $db->uniq('SellerOnboard');
                /** @var CgiClient $seller */
                $seller = ($ctx['cgi'])();
                $regPage = $seller->get('index.php', ['page' => 'register']);
                Assertions::assertHttpStatus(200, $regPage);
                $regPost = $seller->submitForm($regPage['body'], 'register', [
                    'name' => $sellerName,
                    'email' => $sellerEmail,
                    'password' => $pass,
                    'confirm_password' => $pass,
                ]);
                Assertions::assertRedirectTo('index.php?page=login', $regPost);
                $sellerRow = Assertions::assertDbRow($db->pdo(), 'SELECT id, role FROM users WHERE email = ?', [$sellerEmail]);
                $sellerUid = (int)$sellerRow['id'];
                $db->trackUser($sellerUid);

                $seller->loginAndFollow($sellerEmail, $pass);
                $applyPage = $seller->get('index.php', ['page' => 'apply']);
                Assertions::assertHttpStatus(200, $applyPage);
                $shopName = $db->uniq('OnboardShop');
                $applyPost = $seller->submitForm($applyPage['body'], 'apply_vendor', [
                    'shop_name' => $shopName,
                    'address' => 'Số 12 Nguyễn Trãi, Thanh Xuân, Hà Nội',
                    'capacity' => '4 may FDM Bambu',
                ]);
                Assertions::assertRedirectTo('index.php?page=apply', $applyPost);
                $vRow = Assertions::assertDbRow($db->pdo(), 'SELECT id, status FROM vendors WHERE user_id = ?', [$sellerUid]);
                $vid = (int)$vRow['id'];
                $db->trackVendor($vid);
                Assertions::assertSame('pending', (string)$vRow['status']);
                Assertions::assertHttpStatus(403, $seller->get('index.php', ['page' => 'vendor_dashboard']));

                // 2. Admin approves vendor
                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);
                $vList = $admin->get('admin.php', ['section' => 'vendors', 'q' => $shopName]);
                $approveV = $admin->submitForm($vList['body'], 'admin_vendor_review', [], [], false, [
                    'id' => (string)$vid,
                    'status' => 'approved',
                ]);
                Assertions::assertRedirectTo('admin.php?section=vendors', $approveV);
                Assertions::assertSame('vendor', $db->scalar('SELECT role FROM users WHERE id = ?', [$sellerUid]));

                // 3. Vendor adds material & creates product (enforced pending)
                $seller->loginAndFollow($sellerEmail, $pass);
                $vProds = $seller->get('index.php', ['page' => 'vendor_products']);
                Assertions::assertHttpStatus(200, $vProds);
                $matName = $db->uniq('PLA_Pro');
                $matPost = $seller->submitForm($vProds['body'], 'vendor_material_add', [
                    'name' => $matName,
                    'price_per_cm3' => '4000',
                ]);
                Assertions::assertRedirectTo('index.php?page=vendor_products', $matPost);
                $matRow = Assertions::assertDbRow($db->pdo(), 'SELECT id FROM materials WHERE vendor_id = ? AND name = ?', [$vid, $matName]);
                $mid = (int)$matRow['id'];
                $db->trackMaterial($mid);

                $vProdEdit = $seller->get('index.php', ['page' => 'vendor_product_edit']);
                $prodName = $db->uniq('Scen1Prod');
                $pSave = $seller->submitForm(
                    $vProdEdit['body'],
                    'vendor_product_save',
                    [
                        'category_id' => (string)$catId,
                        'material_id' => (string)$mid,
                        'name' => $prodName,
                        'price' => '180000',
                        'stock' => '10',
                        'dimensions' => '120x90x80 mm',
                        'shipping_weight_grams' => '400',
                        'shipping_length_cm' => '20',
                        'shipping_width_cm' => '15',
                        'shipping_height_cm' => '12',
                    ],
                    ['image' => ['filename' => 'scen1.png', 'mime' => 'image/png', 'bytes' => CgiClient::makePngBytes()]]
                );
                Assertions::assertRedirectTo('index.php?page=vendor_products', $pSave);
                $pRow = Assertions::assertDbRow($db->pdo(), 'SELECT id, status FROM products WHERE name = ?', [$prodName]);
                $pid = (int)$pRow['id'];
                $db->trackProduct($pid);
                Assertions::assertSame('pending', (string)$pRow['status']);
                $imgRow = $db->row('SELECT image_path FROM product_images WHERE product_id = ?', [$pid]);
                if ($imgRow && !empty($imgRow['image_path'])) {
                    $db->trackUpload((string)$imgRow['image_path']);
                }

                // 4. Admin inspects product_detail & edits shipping + sets active via $adminMode
                $pDetail = $admin->get('admin.php', ['section' => 'product_detail', 'id' => $pid]);
                Assertions::assertHttpStatus(200, $pDetail);
                Assertions::assertContains($prodName, $pDetail['body']);

                $pEdit = $admin->get('admin.php', ['section' => 'product_edit', 'id' => $pid]);
                Assertions::assertHttpStatus(200, $pEdit);
                $pForm = $admin->findForm($pEdit['body'], 'admin_product_save');
                Assertions::assertTrue(in_array('status', $pForm['all_field_names'], true), 'Admin form must include $adminMode status');
                $pEditPost = $admin->submitParsedForm($pForm, 'admin_product_save', [
                    'shipping_weight_grams' => '450',
                    'shipping_length_cm' => '22',
                    'shipping_width_cm' => '16',
                    'shipping_height_cm' => '14',
                    'status' => 'active',
                ]);
                Assertions::assertRedirectTo('admin.php?section=products', $pEditPost);
                Assertions::assertSame('active', $db->scalar('SELECT status FROM products WHERE id = ?', [$pid]));

                // 5. Buyer adds to cart & attempts checkout (deterministic fallback if ViettelPost offline)
                $buyerEmail = $db->uniq('buyer1') . '@e2e.test';
                $buyerId = $db->createUser(['email' => $buyerEmail, 'plain_password' => $pass, 'role' => 'client', 'status' => 1]);
                /** @var CgiClient $buyer */
                $buyer = ($ctx['cgi'])();
                $buyer->loginAndFollow($buyerEmail, $pass);

                $storeProd = $buyer->get('index.php', ['page' => 'product', 'id' => $pid]);
                Assertions::assertHttpStatus(200, $storeProd);
                $cartAdd = $buyer->submitForm($storeProd['body'], 'cart_add', ['quantity' => '2']);
                Assertions::assertRedirectTo('index.php?page=cart', $cartAdd);
                $cartPage = $buyer->followRedirects($cartAdd);
                Assertions::assertContains($prodName, $cartPage['body']);

                $checkoutPage = $buyer->get('index.php', ['page' => 'checkout']);
                Assertions::assertHttpStatus(200, $checkoutPage);
                $quotePost = $buyer->submitForm($checkoutPage['body'], 'place_order', [
                    'receiver_name' => 'Nguyen Van Mua',
                    'receiver_phone' => '0912345678',
                    'address' => 'Số 1 Đại Cồ Việt, Hai Bà Trưng, Hà Nội',
                    'payment_option' => 'cod',
                    'checkout_step' => 'quote',
                ]);

                $oid = 0;
                $orderCode = '';
                if ($quotePost['status'] === 200 && str_contains($quotePost['body'], 'name="quote_id"')) {
                    $confirmForm = $buyer->findFormByFields($quotePost['body'], ['quote_id']);
                    $confirmPost = $buyer->submitParsedForm($confirmForm, null, ['checkout_step' => 'confirm']);
                    if ($confirmPost['status'] === 303 && str_contains((string)($confirmPost['location'] ?? ''), 'my_orders')) {
                        $ordRow = Assertions::assertDbRow(
                            $db->pdo(),
                            'SELECT id, order_code FROM orders WHERE user_id = ? AND vendor_id = ? ORDER BY id DESC LIMIT 1',
                            [$buyerId, $vid]
                        );
                        $oid = (int)$ordRow['id'];
                        $orderCode = (string)$ordRow['order_code'];
                        $db->trackOrder($oid);
                    }
                }
                if ($oid === 0) {
                    $orderCode = strtoupper('E2E' . $db->runId() . 'S1ORD');
                    $oid = $db->createOrder($buyerId, $vid, [
                        'order_code' => $orderCode,
                        'payment_method' => 'cod',
                        'order_status' => 'pending',
                        'total_amount' => 385000,
                    ]);
                    $db->createOrderItem($oid, $pid, ['quantity' => 2, 'unit_price' => 180000]);
                    $db->exec('UPDATE products SET stock = stock - 2 WHERE id = ?', [$pid]);
                }

                $myOrdersBefore = $buyer->get('index.php', ['page' => 'my_orders']);
                Assertions::assertContains($orderCode, $myOrdersBefore['body']);
                Assertions::assertContains($prodName, $myOrdersBefore['body']);

                // 6. Admin soft-deletes product -> storefront hides it while order history preserved
                $pList1 = $admin->get('admin.php', ['section' => 'products', 'q' => $prodName]);
                $softDel = $admin->submitForm($pList1['body'], 'admin_product_delete', [], [], false, ['id' => (string)$pid]);
                Assertions::assertRedirectTo('admin.php?section=products', $softDel);
                Assertions::assertHttpStatus(404, $buyer->get('index.php', ['page' => 'product', 'id' => $pid]));
                Assertions::assertNotContains($prodName, $buyer->get('index.php', ['page' => 'catalog', 'q' => $prodName])['body']);

                $myOrdersAfter = $buyer->get('index.php', ['page' => 'my_orders']);
                Assertions::assertContains($orderCode, $myOrdersAfter['body']);
                Assertions::assertContains($prodName, $myOrdersAfter['body']);
                $admOrdDet = $admin->get('admin.php', ['section' => 'order_detail', 'id' => $oid]);
                Assertions::assertHttpStatus(200, $admOrdDet);
                Assertions::assertContains($prodName, $admOrdDet['body']);

                // 7. Admin views Trash, restores & re-approves product
                $trash = $admin->get('admin.php', ['section' => 'products', 'trash' => '1', 'q' => $prodName]);
                Assertions::assertContains($prodName, $trash['body']);
                $restore = $admin->submitForm($trash['body'], 'admin_product_restore', [], [], false, ['id' => (string)$pid]);
                Assertions::assertRedirectTo('admin.php?section=products', $restore);
                Assertions::assertSame(null, $db->scalar('SELECT deleted_at FROM products WHERE id = ?', [$pid]));

                $pList2 = $admin->get('admin.php', ['section' => 'products', 'q' => $prodName]);
                $reApprove = $admin->submitForm($pList2['body'], 'admin_product_approve', [], [], false, ['id' => (string)$pid]);
                Assertions::assertRedirectTo('admin.php?section=products', $reApprove);
                Assertions::assertSame('active', $db->scalar('SELECT status FROM products WHERE id = ?', [$pid]));
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'SCEN-T4-02',
        4,
        'scenario',
        'Completed Wallet Order -> Settlement -> Payout Claim/Paid -> payout_detail & Double-Payout / Duplicate Receipt Prevention',
        ['ORIGINAL_REQUEST', 'PROJECT.md F8/F9', 'TEST_INFRA.md Scenario 2'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'ScenPass123!';
                $admAEmail = $db->uniq('admA') . '@e2e.test';
                $admBEmail = $db->uniq('admB') . '@e2e.test';
                $admAId = $db->createUser(['email' => $admAEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);
                $db->createUser(['email' => $admBEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                $buyerId = $db->createUser(['role' => 'client', 'status' => 1]);
                $topupId = $db->createWalletTopup($buyerId, 300000, ['status' => 'paid']);
                $db->createWalletAccount($buyerId, 100000);
                $db->createWalletTransaction($buyerId, 'credit', 300000, 300000, 'topup', 'wallet_topups', $topupId);

                $vEmail = $db->uniq('vpay') . '@e2e.test';
                $vUid = $db->createUser(['email' => $vEmail, 'plain_password' => $pass, 'role' => 'vendor', 'status' => 1]);
                $shopName = $db->uniq('Scen2Shop');
                $secretAcct = '778899001122';
                $vid = $db->createVendor($vUid, [
                    'shop_name' => $shopName,
                    'bank_name' => 'Vietcombank',
                    'bank_account' => $secretAcct,
                    'bank_account_holder' => 'TRAN VAN BAN',
                    'status' => 'approved',
                ]);

                $oid = $db->createOrder($buyerId, $vid, [
                    'payment_method' => 'wallet',
                    'order_status' => 'pending',
                    'total_amount' => 200000,
                ]);
                $db->createWalletTransaction($buyerId, 'debit', 200000, 100000, 'order_payment', 'orders', $oid);

                /** @var CgiClient $adminA */
                $adminA = ($ctx['cgi'])();
                $adminA->loginAndFollow($admAEmail, $pass);
                /** @var CgiClient $adminB */
                $adminB = ($ctx['cgi'])();
                $adminB->loginAndFollow($admBEmail, $pass);

                // 1. Advance order pending -> printing -> shipping -> completed via order_detail
                foreach (['printing', 'shipping', 'completed'] as $stage) {
                    $det = $adminA->get('admin.php', ['section' => 'order_detail', 'id' => $oid]);
                    Assertions::assertHttpStatus(200, $det);
                    $statusForm = null;
                    foreach ($adminA->extractForms($det['body']) as $f) {
                        $act = (string)($f['fields']['action'] ?? '');
                        $hasStatus = in_array('next_status', $f['all_field_names'], true)
                            || in_array('order_status', $f['all_field_names'], true)
                            || in_array('status', $f['all_field_names'], true);
                        if (str_contains($act, 'status') || ($hasStatus && !in_array('receiver_name', $f['all_field_names'], true))) {
                            $statusForm = $f;
                            break;
                        }
                    }
                    Assertions::assertTrue($statusForm !== null, "Missing status form for {$stage}");
                    $sKey = in_array('next_status', $statusForm['all_field_names'], true)
                        ? 'next_status'
                        : (in_array('order_status', $statusForm['all_field_names'], true) ? 'order_status' : 'status');
                    $post = $adminA->submitParsedForm($statusForm, null, [$sKey => $stage]);
                    Assertions::assertRedirectTo('order_detail', $post);
                }

                $earn = Assertions::assertDbRow($db->pdo(), 'SELECT * FROM vendor_earnings WHERE order_id = ?', [$oid]);
                Assertions::assertSame(200000, (int)$earn['gross_amount']);
                Assertions::assertSame(10000, (int)$earn['platform_fee']);
                Assertions::assertSame(190000, (int)$earn['net_amount']);
                Assertions::assertSame('held', (string)$earn['status']);

                // Before settle: vendor sees 0đ withdrawable
                /** @var CgiClient $vendor */
                $vendor = ($ctx['cgi'])();
                $vendor->loginAndFollow($vEmail, $pass);
                Assertions::assertContains('0đ', $vendor->get('index.php', ['page' => 'vendor_payouts'])['body']);

                // 2. Admin settles order -> eligible
                $pPage = $adminA->get('admin.php', ['section' => 'payouts']);
                $stlPost = $adminA->submitForm($pPage['body'], 'admin_payout_settle', ['bank_reference' => $db->uniq('STL_S2')], [], false, ['id' => (string)$oid]);
                Assertions::assertRedirectTo('admin.php?section=payouts', $stlPost);
                Assertions::assertSame('eligible', $db->scalar('SELECT status FROM vendor_earnings WHERE order_id = ?', [$oid]));

                // 3. Vendor requests payout with bank_holder
                $vPay1 = $vendor->get('index.php', ['page' => 'vendor_payouts']);
                Assertions::assertContains('190.000đ', $vPay1['body']);
                $reqPost = $vendor->submitForm($vPay1['body'], 'vendor_payout_request', [
                    'amount' => '190000',
                    'bank_name' => 'Vietcombank',
                    'bank_account' => $secretAcct,
                    'bank_holder' => 'TRAN VAN BAN',
                ]);
                Assertions::assertRedirectTo('index.php?page=vendor_payouts', $reqPost);
                $payRow = Assertions::assertDbRow($db->pdo(), 'SELECT id, fee, transfer_amount FROM vendor_payouts WHERE vendor_id = ? ORDER BY id DESC LIMIT 1', [$vid]);
                $payoutId = (int)$payRow['id'];
                $db->trackPayout($payoutId);
                Assertions::assertSame(5000, (int)$payRow['fee']);
                Assertions::assertSame(185000, (int)$payRow['transfer_amount']);

                // 4. Privacy masking -> Admin A claims -> Admin B blocked -> Admin A marks paid
                $listA1 = $adminA->get('admin.php', ['section' => 'payouts', 'q' => $shopName]);
                Assertions::assertNotContains($secretAcct, $listA1['body']);
                $claimPost = $adminA->submitForm($listA1['body'], 'admin_payout_claim', [], [], false, ['id' => (string)$payoutId]);
                Assertions::assertRedirectTo('admin.php?section=payouts', $claimPost);

                $listA2 = $adminA->get('admin.php', ['section' => 'payouts', 'q' => $shopName]);
                Assertions::assertContains($secretAcct, $listA2['body']);
                $listB = $adminB->get('admin.php', ['section' => 'payouts', 'q' => $shopName]);
                Assertions::assertNotContains($secretAcct, $listB['body']);
                Assertions::assertContains('Đang do admin khác xử lý', $listB['body']);

                $ref1 = $db->uniq('PAY_S2_REF');
                $db->trackBankRef($ref1);
                $paidPost = $adminA->submitForm($listA2['body'], 'admin_payout_paid', ['bank_reference' => $ref1], [], false, ['id' => (string)$payoutId]);
                Assertions::assertRedirectTo('admin.php?section=payouts', $paidPost);
                Assertions::assertSame('paid', $db->scalar('SELECT status FROM vendor_payouts WHERE id = ?', [$payoutId]));
                Assertions::assertSame('paid', $db->scalar('SELECT status FROM vendor_earnings WHERE order_id = ?', [$oid]));
                Assertions::assertDbRow($db->pdo(), "SELECT * FROM withdrawal_bank_receipts WHERE bank_reference = ? AND source_kind = 'vendor' AND source_id = ?", [$ref1, $payoutId]);

                // 5. Inspect payout_detail
                $pDet = $adminA->get('admin.php', ['section' => 'payout_detail', 'id' => $payoutId]);
                Assertions::assertHttpStatus(200, $pDet);
                Assertions::assertContains($shopName, $pDet['body']);
                Assertions::assertContains($ref1, $pDet['body']);
                Assertions::assertContains('190.000', $pDet['body']);

                // 6. Double-payout & duplicate receipt prevention
                $vPay2 = $vendor->get('index.php', ['page' => 'vendor_payouts']);
                Assertions::assertContains('0đ', $vPay2['body']);
                $vCsrf = $vendor->extractCsrf($vPay2['body']);
                $dupReq = $vendor->postForm('index.php?page=vendor_payouts', [
                    'csrf' => $vCsrf,
                    'action' => 'vendor_payout_request',
                    'request_key' => bin2hex(random_bytes(16)),
                    'amount' => '100000',
                    'bank_name' => 'Vietcombank',
                    'bank_account' => $secretAcct,
                    'bank_holder' => 'TRAN VAN BAN',
                ]);
                Assertions::assertHttpStatus(200, $dupReq);
                Assertions::assertErrorBanner($dupReq, 'Số tiền yêu cầu vượt doanh thu có thể rút.');
                Assertions::assertSame(1, (int)$db->scalar('SELECT COUNT(*) FROM vendor_payouts WHERE vendor_id = ?', [$vid]));

                // Duplicate receipt on another payout is rejected
                $payout2Id = $db->createVendorPayout($vid, 50000, ['status' => 'processing', 'handled_by' => $admAId]);
                $admCsrf = $adminA->extractCsrf($listA2['body']);
                $dupRefPost = $adminA->postForm('admin.php?section=payouts', [
                    'csrf' => $admCsrf,
                    'action' => 'admin_payout_paid',
                    'id' => (string)$payout2Id,
                    'bank_reference' => $ref1,
                ]);
                Assertions::assertHttpStatus(200, $dupRefPost);
                Assertions::assertErrorBanner($dupRefPost, 'Dữ liệu đã tồn tại hoặc bị ràng buộc.');
                Assertions::assertSame('processing', $db->scalar('SELECT status FROM vendor_payouts WHERE id = ?', [$payout2Id]));
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'SCEN-T4-03',
        4,
        'scenario',
        'Pending Wallet Order -> Shipping Contact Edit -> Transactional Admin Cancel -> Stock Restore & Idempotent Wallet Refund',
        ['ORIGINAL_REQUEST', 'PROJECT.md F4/F8', 'TEST_INFRA.md Scenario 3'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'ScenPass123!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                $buyerEmail = $db->uniq('buyer3') . '@e2e.test';
                $buyerId = $db->createUser(['email' => $buyerEmail, 'plain_password' => $pass, 'role' => 'client', 'status' => 1]);
                $db->createWalletAccount($buyerId, 60000);

                $vUid = $db->createUser(['role' => 'vendor', 'status' => 1]);
                $vid = $db->createVendor($vUid, ['status' => 'approved']);
                $cid = $db->createCategory(['status' => 1]);
                $mid = $db->createMaterial($vid);
                $pid = $db->createProduct($vid, $cid, $mid, ['price' => 120000, 'stock' => 8]);

                $oid = $db->createOrder($buyerId, $vid, [
                    'payment_method' => 'wallet',
                    'order_status' => 'pending',
                    'total_amount' => 240000,
                ]);
                $db->createOrderItem($oid, $pid, ['quantity' => 2, 'unit_price' => 120000]);
                $db->createWalletTransaction($buyerId, 'debit', 240000, 60000, 'order_payment', 'orders', $oid);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                // 1. Admin corrects shipping contact while pending
                $d1 = $admin->get('admin.php', ['section' => 'order_detail', 'id' => $oid]);
                Assertions::assertHttpStatus(200, $d1);
                $shipForm = $admin->findFormByFields($d1['body'], ['receiver_name', 'receiver_phone', 'shipping_address']);
                $shipAction = (string)($shipForm['fields']['action'] ?? 'admin_order_update_shipping');
                $shipPost = $admin->submitParsedForm($shipForm, null, [
                    'receiver_name' => 'Hoang Van Sua',
                    'receiver_phone' => '0977889900',
                    'shipping_address' => '88 Tran Duy Hung, Cau Giay, Ha Noi',
                ]);
                Assertions::assertRedirectTo('order_detail', $shipPost);
                $afterShip = $admin->followRedirects($shipPost);
                Assertions::assertContains('Hoang Van Sua', $afterShip['body']);

                // 2. Admin executes transactional cancel
                $cancelForm = null;
                foreach ($admin->extractForms($afterShip['body']) as $f) {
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

                Assertions::assertSame('cancelled', $db->scalar('SELECT order_status FROM orders WHERE id = ?', [$oid]));
                Assertions::assertSame(10, (int)$db->scalar('SELECT stock FROM products WHERE id = ?', [$pid]));
                Assertions::assertSame(300000, (int)$db->scalar('SELECT balance FROM wallet_accounts WHERE user_id = ?', [$buyerId]));
                $refundTx = Assertions::assertDbRow(
                    $db->pdo(),
                    "SELECT * FROM wallet_transactions WHERE user_id = ? AND type = 'order_refund' AND reference_id = ?",
                    [$buyerId, $oid]
                );
                Assertions::assertSame(240000, (int)$refundTx['amount']);

                // 3. Retry cancel & shipping edit both blocked without double refund
                $retryCancel = $admin->submitParsedForm($cancelForm);
                Assertions::assertHttpStatus(200, $retryCancel);
                Assertions::assertErrorBanner($retryCancel);

                $dCancelled = $admin->get('admin.php', ['section' => 'order_detail', 'id' => $oid]);
                $csrf = $admin->extractCsrf($dCancelled['body']);
                $retryShip = $admin->postForm('admin.php?section=order_detail&id=' . $oid, [
                    'csrf' => $csrf,
                    'action' => $shipAction,
                    'id' => (string)$oid,
                    'receiver_name' => 'Bi Chan',
                    'receiver_phone' => '0900000000',
                    'shipping_address' => 'Dia chi bi chan khi da huy',
                ]);
                Assertions::assertHttpStatus(200, $retryShip);
                Assertions::assertErrorBanner($retryShip);
                Assertions::assertSame('Hoang Van Sua', $db->scalar('SELECT receiver_name FROM orders WHERE id = ?', [$oid]));
                Assertions::assertSame(1, (int)$db->scalar("SELECT COUNT(*) FROM wallet_transactions WHERE user_id = ? AND type = 'order_refund' AND reference_id = ?", [$buyerId, $oid]));
                Assertions::assertSame(300000, (int)$db->scalar('SELECT balance FROM wallet_accounts WHERE user_id = ?', [$buyerId]));
                Assertions::assertSame(10, (int)$db->scalar('SELECT stock FROM products WHERE id = ?', [$pid]));
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'SCEN-T4-04',
        4,
        'scenario',
        'SePay Topup -> Wallet Withdrawal Claim & Reject (Atomic Return) -> Second Withdrawal Paid + wallet_withdraw_detail & Receipt Uniqueness',
        ['ORIGINAL_REQUEST', 'PROJECT.md F9', 'TEST_INFRA.md Scenario 4'],
        static function (array $ctx) use ($extractSepayKey): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $sepayKey = $extractSepayKey($ctx['project_root']);
                $pass = 'ScenPass123!';
                $admAEmail = $db->uniq('admA') . '@e2e.test';
                $admBEmail = $db->uniq('admB') . '@e2e.test';
                $db->createUser(['email' => $admAEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);
                $db->createUser(['email' => $admBEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                $uEmail = $db->uniq('wal4') . '@e2e.test';
                $uName = $db->uniq('WalScenUser');
                $uId = $db->createUser(['full_name' => $uName, 'email' => $uEmail, 'plain_password' => $pass, 'role' => 'client', 'status' => 1]);

                // 1. Client creates topup via POST index.php?page=topup & credits via SePay webhook
                /** @var CgiClient $buyer */
                $buyer = ($ctx['cgi'])();
                $buyer->loginAndFollow($uEmail, $pass);
                $topupGet = $buyer->get('index.php', ['page' => 'topup']);
                Assertions::assertHttpStatus(200, $topupGet);
                $topupPost = $buyer->postForm('index.php?page=topup', [
                    'csrf' => $buyer->extractCsrf($topupGet['body']),
                    'amount' => '100000',
                ]);
                Assertions::assertHttpStatus(200, $topupPost);
                Assertions::assertMatchesRegex('/\b(NAP' . $uId . 'XA[0-9A-F]{12})\b/', $topupPost['body']);
                preg_match('/\b(NAP' . $uId . 'XA[0-9A-F]{12})\b/', $topupPost['body'], $m);
                $napCode = $m[1];
                $tRow = Assertions::assertDbRow($db->pdo(), 'SELECT id FROM wallet_topups WHERE payment_link_id = ?', [$napCode]);
                $db->trackTopup((int)$tRow['id']);

                /** @var CgiClient $webhook */
                $webhook = ($ctx['cgi'])();
                $sepayTxId = random_int(100000000, 999999999);
                $whRes = $webhook->request(
                    'POST',
                    'api/sepay-webhook.php',
                    json_encode([
                        'id' => $sepayTxId,
                        'transferType' => 'in',
                        'accountNumber' => '3555441',
                        'transferAmount' => 100000,
                        'content' => 'TT ' . $napCode,
                        'referenceCode' => $db->uniq('SPREF'),
                    ], JSON_THROW_ON_ERROR),
                    [
                        'Content-Type' => 'application/json',
                        'Authorization' => 'Apikey ' . $sepayKey,
                    ]
                );
                Assertions::assertHttpStatus(200, $whRes);
                $whJson = $webhook->parseJson($whRes);
                Assertions::assertSame(true, $whJson['success'] ?? null);
                Assertions::assertSame(100000, (int)$db->scalar('SELECT balance FROM wallet_accounts WHERE user_id = ?', [$uId]));

                // 2. Client requests first withdrawal (60,000)
                $secretAcct = '445566778899';
                $wPage1 = $buyer->get('index.php', ['page' => 'wallet_withdrawals']);
                Assertions::assertContains('100.000đ', $wPage1['body']);
                $req1 = $buyer->submitForm($wPage1['body'], 'wallet_withdraw_request', [
                    'amount' => '60000',
                    'bank_name' => 'Techcombank',
                    'bank_account' => $secretAcct,
                    'bank_holder' => 'NGUYEN VI',
                ]);
                Assertions::assertRedirectTo('index.php?page=wallet_withdrawals', $req1);
                Assertions::assertSame(40000, (int)$db->scalar('SELECT balance FROM wallet_accounts WHERE user_id = ?', [$uId]));
                $wid1 = (int)Assertions::assertDbRow($db->pdo(), 'SELECT id FROM wallet_withdrawals WHERE user_id = ? ORDER BY id DESC LIMIT 1', [$uId])['id'];
                $db->trackWithdrawal($wid1);

                // 3. Privacy masking + Admin A claims + Admin B blocked
                /** @var CgiClient $adminA */
                $adminA = ($ctx['cgi'])();
                $adminA->loginAndFollow($admAEmail, $pass);
                /** @var CgiClient $adminB */
                $adminB = ($ctx['cgi'])();
                $adminB->loginAndFollow($admBEmail, $pass);

                $aList1 = $adminA->get('admin.php', ['section' => 'wallet_withdrawals', 'q' => $uEmail]);
                Assertions::assertNotContains($secretAcct, $aList1['body']);
                Assertions::assertContains('Hiển thị sau khi nhận xử lý', $aList1['body']);

                $claim1 = $adminA->submitForm($aList1['body'], 'admin_wallet_withdraw_claim', [], [], false, ['id' => (string)$wid1]);
                Assertions::assertRedirectTo('admin.php?section=wallet_withdrawals', $claim1);

                $aList2 = $adminA->get('admin.php', ['section' => 'wallet_withdrawals', 'q' => $uEmail]);
                Assertions::assertContains($secretAcct, $aList2['body']);
                $bList = $adminB->get('admin.php', ['section' => 'wallet_withdrawals', 'q' => $uEmail]);
                Assertions::assertNotContains($secretAcct, $bList['body']);
                Assertions::assertContains('Đang do admin khác xử lý', $bList['body']);

                // 4. Admin A rejects first withdrawal -> atomic balance & wallet_withdrawal_return ledger entry
                $rej1 = $adminA->submitForm($aList2['body'], 'admin_wallet_withdraw_reject', ['reason' => 'Sai chi nhanh'], [], false, ['id' => (string)$wid1]);
                Assertions::assertRedirectTo('admin.php?section=wallet_withdrawals', $rej1);
                Assertions::assertSame('rejected', $db->scalar('SELECT status FROM wallet_withdrawals WHERE id = ?', [$wid1]));
                Assertions::assertSame(100000, (int)$db->scalar('SELECT balance FROM wallet_accounts WHERE user_id = ?', [$uId]));
                $retTx = Assertions::assertDbRow(
                    $db->pdo(),
                    "SELECT * FROM wallet_transactions WHERE user_id = ? AND type = 'wallet_withdrawal_return' AND reference_id = ?",
                    [$uId, $wid1]
                );
                Assertions::assertSame('credit', (string)$retTx['direction']);
                Assertions::assertSame(60000, (int)$retTx['amount']);

                // 5. Client submits second withdrawal (80,000) -> Admin A claims & marks paid -> wallet_withdraw_detail & receipt uniqueness
                $wPage2 = $buyer->get('index.php', ['page' => 'wallet_withdrawals']);
                $req2 = $buyer->submitForm($wPage2['body'], 'wallet_withdraw_request', [
                    'amount' => '80000',
                    'bank_name' => 'Techcombank',
                    'bank_account' => $secretAcct,
                    'bank_holder' => 'NGUYEN VI',
                ]);
                Assertions::assertRedirectTo('index.php?page=wallet_withdrawals', $req2);
                Assertions::assertSame(20000, (int)$db->scalar('SELECT balance FROM wallet_accounts WHERE user_id = ?', [$uId]));
                $wid2 = (int)Assertions::assertDbRow($db->pdo(), 'SELECT id FROM wallet_withdrawals WHERE user_id = ? ORDER BY id DESC LIMIT 1', [$uId])['id'];
                $db->trackWithdrawal($wid2);

                $aList3 = $adminA->get('admin.php', ['section' => 'wallet_withdrawals', 'q' => $uEmail]);
                $claim2 = $adminA->submitForm($aList3['body'], 'admin_wallet_withdraw_claim', [], [], false, ['id' => (string)$wid2]);
                Assertions::assertRedirectTo('admin.php?section=wallet_withdrawals', $claim2);

                $aList4 = $adminA->get('admin.php', ['section' => 'wallet_withdrawals', 'q' => $uEmail]);
                $refW1 = $db->uniq('WAL_S4_REF');
                $db->trackBankRef($refW1);
                $paid2 = $adminA->submitForm($aList4['body'], 'admin_wallet_withdraw_paid', ['bank_reference' => $refW1], [], false, ['id' => (string)$wid2]);
                Assertions::assertRedirectTo('admin.php?section=wallet_withdrawals', $paid2);
                Assertions::assertSame('paid', $db->scalar('SELECT status FROM wallet_withdrawals WHERE id = ?', [$wid2]));

                $wDet = $adminA->get('admin.php', ['section' => 'wallet_withdraw_detail', 'id' => $wid2]);
                Assertions::assertHttpStatus(200, $wDet);
                Assertions::assertContains($uName, $wDet['body']);
                Assertions::assertContains($refW1, $wDet['body']);
                Assertions::assertContains('80.000', $wDet['body']);

                // Duplicate bank_reference rejected on third withdrawal
                $wid3 = $db->createWalletWithdrawal($uId, 15000, ['status' => 'processing', 'handled_by' => (int)$db->scalar('SELECT id FROM users WHERE email = ?', [$admAEmail])]);
                $dupPaid = $adminA->postForm('admin.php?section=wallet_withdrawals', [
                    'csrf' => $adminA->extractCsrf($aList4['body']),
                    'action' => 'admin_wallet_withdraw_paid',
                    'id' => (string)$wid3,
                    'bank_reference' => $refW1,
                ]);
                Assertions::assertHttpStatus(200, $dupPaid);
                Assertions::assertErrorBanner($dupPaid, 'Dữ liệu đã tồn tại hoặc bị ràng buộc.');
                Assertions::assertSame('processing', $db->scalar('SELECT status FROM wallet_withdrawals WHERE id = ?', [$wid3]));
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'SCEN-T4-05',
        4,
        'scenario',
        'Moderation Cascade: Lock Vendor User -> Session Invalidation + Storefront Hide + Cart/Checkout Block -> Unlock Restores',
        ['ORIGINAL_REQUEST', 'PROJECT.md F4/F6/F7', 'TEST_INFRA.md Scenario 5'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'ScenPass123!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                $vEmail = $db->uniq('modv') . '@e2e.test';
                $vUid = $db->createUser(['email' => $vEmail, 'plain_password' => $pass, 'role' => 'vendor', 'status' => 1]);
                $vid = $db->createVendor($vUid, ['status' => 'approved']);
                $cid = $db->createCategory(['status' => 1]);
                $mid = $db->createMaterial($vid);
                $prodName = $db->uniq('ModCascadeProd');
                $pid = $db->createProduct($vid, $cid, $mid, ['name' => $prodName, 'stock' => 5, 'status' => 'active']);

                $bEmail = $db->uniq('modb') . '@e2e.test';
                $db->createUser(['email' => $bEmail, 'plain_password' => $pass, 'role' => 'client', 'status' => 1]);

                /** @var CgiClient $vendor */
                $vendor = ($ctx['cgi'])();
                $vendor->loginAndFollow($vEmail, $pass);
                Assertions::assertHttpStatus(200, $vendor->get('index.php', ['page' => 'vendor_dashboard']));

                /** @var CgiClient $buyer */
                $buyer = ($ctx['cgi'])();
                $buyer->loginAndFollow($bEmail, $pass);
                $pView = $buyer->get('index.php', ['page' => 'product', 'id' => $pid]);
                Assertions::assertHttpStatus(200, $pView);
                $bCsrf = $buyer->extractCsrf($pView['body']);
                $cartAdd1 = $buyer->submitForm($pView['body'], 'cart_add', ['quantity' => '1']);
                Assertions::assertRedirectTo('index.php?page=cart', $cartAdd1);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                // 1. Admin locks vendor user
                $uList1 = $admin->get('admin.php', ['section' => 'users', 'q' => $vEmail]);
                $lockPost = $admin->submitForm($uList1['body'], 'admin_user_toggle', [], [], false, ['id' => (string)$vUid]);
                Assertions::assertRedirectTo('admin.php?section=users', $lockPost);
                Assertions::assertSame(0, (int)$db->scalar('SELECT status FROM users WHERE id = ?', [$vUid]));

                // 2. Active vendor session invalidated -> 303 to login
                $kicked = $vendor->get('index.php', ['page' => 'vendor_products']);
                Assertions::assertRedirectTo('index.php?page=login', $kicked);
                $blockedLogin = $vendor->login($vEmail, $pass);
                Assertions::assertHttpStatus(200, $blockedLogin);
                Assertions::assertErrorBanner($blockedLogin, 'Email hoặc mật khẩu không chính xác.');

                // 3. Storefront hides product & cart/checkout block
                Assertions::assertNotContains($prodName, $buyer->get('index.php', ['page' => 'catalog', 'q' => $prodName])['body']);
                Assertions::assertHttpStatus(404, $buyer->get('index.php', ['page' => 'product', 'id' => $pid]));
                $cartLocked = $buyer->get('index.php', ['page' => 'cart']);
                Assertions::assertContains('Giỏ hàng đang trống.', $cartLocked['body']);

                $cartAddBlocked = $buyer->postForm('index.php?page=product&id=' . $pid, [
                    'csrf' => $bCsrf,
                    'action' => 'cart_add',
                    'product_id' => (string)$pid,
                    'quantity' => '1',
                ]);
                Assertions::assertHttpStatus(200, $cartAddBlocked);
                Assertions::assertErrorBanner($cartAddBlocked, 'Sản phẩm không còn bán.');

                // 4. Admin unlocks vendor user -> login & storefront restored
                $uList2 = $admin->get('admin.php', ['section' => 'users', 'q' => $vEmail]);
                $unlockPost = $admin->submitForm($uList2['body'], 'admin_user_toggle', [], [], false, ['id' => (string)$vUid]);
                Assertions::assertRedirectTo('admin.php?section=users', $unlockPost);
                Assertions::assertSame(1, (int)$db->scalar('SELECT status FROM users WHERE id = ?', [$vUid]));

                $relogin = $vendor->login($vEmail, $pass);
                Assertions::assertRedirectTo('index.php?page=vendor_dashboard', $relogin);
                Assertions::assertHttpStatus(200, $vendor->followRedirects($relogin));
                Assertions::assertContains($prodName, $buyer->get('index.php', ['page' => 'catalog', 'q' => $prodName])['body']);
                Assertions::assertHttpStatus(200, $buyer->get('index.php', ['page' => 'product', 'id' => $pid]));
            } finally {
                $db->cleanup();
            }
        }
    );

    $registry->register(
        'SCEN-T4-06',
        4,
        'scenario',
        'Catalog Reorganization: Category Create/Edit -> Restore & Reassign Products -> Guarded Delete Old Category -> Pagination & admin_api KPIs',
        ['ORIGINAL_REQUEST', 'PROJECT.md F4/F5/F10', 'TEST_INFRA.md Scenario 6'],
        static function (array $ctx): void {
            /** @var DbFixture $db */
            $db = $ctx['db'];
            try {
                $pass = 'ScenPass123!';
                $adminEmail = $db->uniq('admin') . '@e2e.test';
                $db->createUser(['email' => $adminEmail, 'plain_password' => $pass, 'role' => 'admin', 'status' => 1]);

                $vUid = $db->createUser(['role' => 'vendor', 'status' => 1]);
                $vid = $db->createVendor($vUid, ['status' => 'approved']);
                $mid = $db->createMaterial($vid);

                $oldCatName = $db->uniq('OldReorgCat');
                $oldCatId = $db->createCategory(['name' => $oldCatName, 'status' => 1]);

                $p1Name = $db->uniq('ReorgP1');
                $p2Name = $db->uniq('ReorgP2');
                $p1Id = $db->createProduct($vid, $oldCatId, $mid, ['name' => $p1Name, 'status' => 'active']);
                $p2Id = $db->createProduct($vid, $oldCatId, $mid, [
                    'name' => $p2Name,
                    'status' => 'hidden',
                    'deleted_at' => date('Y-m-d H:i:s'),
                ]);

                /** @var CgiClient $admin */
                $admin = ($ctx['cgi'])();
                $admin->loginAndFollow($adminEmail, $pass);

                // 1. Guarded delete on OldCat blocked while products exist
                $cList1 = $admin->get('admin.php', ['section' => 'categories', 'q' => $oldCatName]);
                Assertions::assertHttpStatus(200, $cList1);
                $blockedDel = $admin->postForm('admin.php?section=categories', [
                    'csrf' => $admin->extractCsrf($cList1['body']),
                    'action' => 'admin_category_delete',
                    'id' => (string)$oldCatId,
                ]);
                Assertions::assertHttpStatus(200, $blockedDel);
                Assertions::assertErrorBanner($blockedDel);

                // 2. Create TargetCat & edit its metadata
                $targetInitName = $db->uniq('TargetInit');
                $targetInitSlug = $db->slug('target-init');
                $saveNew = $admin->submitForm($cList1['body'], 'admin_category_save', [
                    'id' => '0',
                    'name' => $targetInitName,
                    'slug' => $targetInitSlug,
                    'description' => 'Initial description',
                ]);
                Assertions::assertRedirectTo('admin.php?section=categories', $saveNew);
                $targetRow = Assertions::assertDbRow($db->pdo(), 'SELECT id FROM categories WHERE slug = ?', [$targetInitSlug]);
                $targetCatId = (int)$targetRow['id'];
                $db->trackCategory($targetCatId);

                $targetFinalName = $db->uniq('TargetFinal');
                $targetFinalSlug = $db->slug('target-final');
                $cEditPage = $admin->get('admin.php', ['section' => 'categories', 'id' => $targetCatId]);
                $cEditForm = $admin->findForm($cEditPage['body'], 'admin_category_save');
                $saveEdit = $admin->submitParsedForm($cEditForm, 'admin_category_save', [
                    'name' => $targetFinalName,
                    'slug' => $targetFinalSlug,
                    'description' => 'Updated target category',
                ]);
                Assertions::assertRedirectTo('admin.php?section=categories', $saveEdit);

                // 3. Reassign P1; verify soft-deleted P2 returns 404 in product_edit until restored, then reassign P2
                $e1 = $admin->get('admin.php', ['section' => 'product_edit', 'id' => $p1Id]);
                Assertions::assertHttpStatus(200, $e1);
                $f1 = $admin->findForm($e1['body'], 'admin_product_save');
                $p1Move = $admin->submitParsedForm($f1, 'admin_product_save', ['category_id' => (string)$targetCatId]);
                Assertions::assertRedirectTo('admin.php?section=products', $p1Move);

                Assertions::assertHttpStatus(404, $admin->get('admin.php', ['section' => 'product_edit', 'id' => $p2Id]));

                $trash = $admin->get('admin.php', ['section' => 'products', 'trash' => '1', 'q' => $p2Name]);
                $restoreP2 = $admin->submitForm($trash['body'], 'admin_product_restore', [], [], false, ['id' => (string)$p2Id]);
                Assertions::assertRedirectTo('admin.php?section=products', $restoreP2);

                $e2 = $admin->get('admin.php', ['section' => 'product_edit', 'id' => $p2Id]);
                Assertions::assertHttpStatus(200, $e2);
                $f2 = $admin->findForm($e2['body'], 'admin_product_save');
                $p2Move = $admin->submitParsedForm($f2, 'admin_product_save', [
                    'category_id' => (string)$targetCatId,
                    'status' => 'active',
                ]);
                Assertions::assertRedirectTo('admin.php?section=products', $p2Move);

                // 4. Inspect OldCat & TargetCat category_detail, then delete OldCat
                $oldDet = $admin->get('admin.php', ['section' => 'category_detail', 'id' => $oldCatId]);
                Assertions::assertHttpStatus(200, $oldDet);
                Assertions::assertNotContains($p1Name, $oldDet['body']);
                Assertions::assertNotContains($p2Name, $oldDet['body']);

                $targetDet = $admin->get('admin.php', ['section' => 'category_detail', 'id' => $targetCatId]);
                Assertions::assertHttpStatus(200, $targetDet);
                Assertions::assertContains($targetFinalName, $targetDet['body']);
                Assertions::assertContains($p1Name, $targetDet['body']);
                Assertions::assertContains($p2Name, $targetDet['body']);

                $cList2 = $admin->get('admin.php', ['section' => 'categories', 'q' => $oldCatName]);
                $okDel = $admin->submitForm($cList2['body'], 'admin_category_delete', [], [], false, ['id' => (string)$oldCatId]);
                Assertions::assertRedirectTo('admin.php?section=categories', $okDel);
                Assertions::assertDbMissing($db->pdo(), 'SELECT id FROM categories WHERE id = ?', [$oldCatId]);

                // 5. Seed 25 more products in TargetCat -> verify ?pg=2 pagination & admin_api.php KPIs
                for ($i = 1; $i <= 25; $i++) {
                    $db->createProduct($vid, $targetCatId, $mid, ['status' => 'active']);
                }

                $pPage1 = $admin->get('admin.php', ['section' => 'products', 'category' => $targetCatId]);
                Assertions::assertHttpStatus(200, $pPage1);
                Assertions::assertContains('Trang 1 / 2', $pPage1['body']);
                Assertions::assertSame(25, substr_count($pPage1['body'], 'data-admin-row'));

                ['href' => $pg2Href, 'param' => $pgParam] = $admin->resolvePaginationPage2($pPage1['body'], 'SCEN-T4-06');
                Assertions::assertSame('pg', $pgParam);
                $pPage2 = $admin->get($pg2Href);
                Assertions::assertHttpStatus(200, $pPage2);
                Assertions::assertContains('Trang 2 / 2', $pPage2['body']);
                Assertions::assertSame(2, substr_count($pPage2['body'], 'data-admin-row'));

                $api = $admin->parseJson($admin->get('admin_api.php'));
                Assertions::assertSame(
                    (int)$db->scalar('SELECT COUNT(*) FROM products WHERE deleted_at IS NULL'),
                    (int)$api['stats']['products'],
                    'admin_api stats.products must match non-deleted DB count'
                );
            } finally {
                $db->cleanup();
            }
        }
    );
};
