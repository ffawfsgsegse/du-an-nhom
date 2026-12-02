<?php
declare(strict_types=1);

final class DbFixture
{
    public const REQUIRED_TABLES = [
        'users',
        'vendors',
        'categories',
        'materials',
        'products',
        'custom_quotes',
        'orders',
        'order_items',
        'reviews',
        'product_images',
        'order_payments',
        'payos_transactions',
        'wallet_accounts',
        'wallet_transactions',
        'wallet_topups',
        'cod_collections',
        'vendor_earnings',
        'demo_payments',
        'vendor_payouts',
        'vendor_payout_lines',
        'vendor_order_settlements',
        'wallet_withdrawals',
        'withdrawal_bank_receipts',
    ];

    private string $projectRoot;
    private string $runId;
    private string $prefix;
    private int $seq = 0;

    /** @var array{host:string, port:string, name:string, user:string, pass:string} */
    private array $dbConfig;
    private ?\PDO $pdo = null;

    /** @var int[] */
    private array $users = [];
    /** @var int[] */
    private array $vendors = [];
    /** @var int[] */
    private array $categories = [];
    /** @var int[] */
    private array $materials = [];
    /** @var int[] */
    private array $products = [];
    /** @var int[] */
    private array $quotes = [];
    /** @var int[] */
    private array $orders = [];
    /** @var int[] */
    private array $reviews = [];
    /** @var int[] */
    private array $topups = [];
    /** @var int[] */
    private array $walletTxIds = [];
    /** @var int[] */
    private array $payouts = [];
    /** @var int[] */
    private array $withdrawals = [];
    /** @var string[] */
    private array $bankRefs = [];
    /** @var string[] */
    private array $uploads = [];

    public function __construct(string $projectRoot, ?string $runId = null)
    {
        $this->projectRoot = rtrim($projectRoot, '/\\');
        $this->runId = $runId ?? bin2hex(random_bytes(4));
        $this->prefix = 'e2e_' . $this->runId . '_';
        $this->dbConfig = $this->resolveDbConfig();
    }

    public static function fromConfig(string $projectRoot, ?string $runId = null): self
    {
        return new self($projectRoot, $runId);
    }

    public function runId(): string
    {
        return $this->runId;
    }

    public function prefix(): string
    {
        return $this->prefix;
    }

    public function uniq(string $label = ''): string
    {
        $this->seq++;
        return $this->prefix . $this->seq . ($label !== '' ? '_' . $label : '');
    }

    public function slug(string $label = ''): string
    {
        $this->seq++;
        $clean = strtolower((string)preg_replace('/[^a-z0-9-]+/i', '-', $label));
        $clean = trim($clean, '-');
        return 'e2e-' . $this->runId . '-' . $this->seq . ($clean !== '' ? '-' . $clean : '');
    }

    public function pdo(): \PDO
    {
        if ($this->pdo === null) {
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                $this->dbConfig['host'],
                $this->dbConfig['port'],
                $this->dbConfig['name']
            );
            $this->pdo = new \PDO(
                $dsn,
                $this->dbConfig['user'],
                $this->dbConfig['pass'],
                [
                    \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
                    \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
                    \PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
        }
        return $this->pdo;
    }

    /**
     * @return array{ok:bool, host:string, port:string, db:string, error:?string}
     */
    public function probeConnection(): array
    {
        try {
            $this->pdo()->query('SELECT 1');
            return [
                'ok' => true,
                'host' => $this->dbConfig['host'],
                'port' => $this->dbConfig['port'],
                'db' => $this->dbConfig['name'],
                'error' => null,
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'host' => $this->dbConfig['host'],
                'port' => $this->dbConfig['port'],
                'db' => $this->dbConfig['name'],
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * @return array{ok:bool, missing_tables:string[], missing_columns:string[]}
     */
    public function verifySchema(): array
    {
        $pdo = $this->pdo();
        $stmt = $pdo->query('SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()');
        $existingTables = [];
        foreach ($stmt->fetchAll(\PDO::FETCH_COLUMN) as $tbl) {
            $existingTables[(string)$tbl] = true;
        }

        $missingTables = [];
        foreach (self::REQUIRED_TABLES as $tbl) {
            if (!isset($existingTables[$tbl])) {
                $missingTables[] = $tbl;
            }
        }

        $colStmt = $pdo->query(
            'SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()'
        );
        $cols = [];
        foreach ($colStmt->fetchAll(\PDO::FETCH_ASSOC) as $c) {
            $cols[$c['TABLE_NAME']][$c['COLUMN_NAME']] = (string)$c['COLUMN_TYPE'];
        }

        $requiredCols = [
            ['vendors', 'bank_account_holder', null],
            ['order_payments', 'payment_provider', ['demo_momo', 'demo_bank']],
            ['products', 'deleted_at', null],
            ['products', 'shipping_weight_grams', null],
            ['products', 'shipping_length_cm', null],
            ['products', 'shipping_width_cm', null],
            ['products', 'shipping_height_cm', null],
            ['orders', 'completed_at', null],
            ['orders', 'shipping_fee', null],
            ['orders', 'shipping_service_code', null],
            ['orders', 'payment_method', ['wallet']],
            ['wallet_transactions', 'type', ['wallet_withdrawal', 'wallet_withdrawal_return']],
        ];

        $missingColumns = [];
        foreach ($requiredCols as [$tbl, $col, $enumTokens]) {
            if (!isset($cols[$tbl][$col])) {
                $missingColumns[] = "{$tbl}.{$col}";
                continue;
            }
            if ($enumTokens !== null) {
                $colType = $cols[$tbl][$col];
                foreach ($enumTokens as $tok) {
                    if (!str_contains($colType, "'{$tok}'")) {
                        $missingColumns[] = "{$tbl}.{$col}(enum missing '{$tok}')";
                    }
                }
            }
        }

        return [
            'ok' => $missingTables === [] && $missingColumns === [],
            'missing_tables' => $missingTables,
            'missing_columns' => $missingColumns,
        ];
    }

    public function row(string $sql, array $params = []): ?array
    {
        $stmt = $this->pdo()->prepare($sql);
        $stmt->execute($params);
        $res = $stmt->fetch(\PDO::FETCH_ASSOC);
        return $res === false ? null : $res;
    }

    public function rows(string $sql, array $params = []): array
    {
        $stmt = $this->pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function scalar(string $sql, array $params = []): mixed
    {
        $stmt = $this->pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn();
    }

    public function exec(string $sql, array $params = []): int
    {
        $stmt = $this->pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    public function trackUser(int $id): void { if ($id > 0) $this->users[] = $id; }
    public function trackVendor(int $id): void { if ($id > 0) $this->vendors[] = $id; }
    public function trackCategory(int $id): void { if ($id > 0) $this->categories[] = $id; }
    public function trackMaterial(int $id): void { if ($id > 0) $this->materials[] = $id; }
    public function trackProduct(int $id): void { if ($id > 0) $this->products[] = $id; }
    public function trackQuote(int $id): void { if ($id > 0) $this->quotes[] = $id; }
    public function trackOrder(int $id): void { if ($id > 0) $this->orders[] = $id; }
    public function trackReview(int $id): void { if ($id > 0) $this->reviews[] = $id; }
    public function trackTopup(int $id): void { if ($id > 0) $this->topups[] = $id; }
    public function trackWalletTx(int $id): void { if ($id > 0) $this->walletTxIds[] = $id; }
    public function trackPayout(int $id): void { if ($id > 0) $this->payouts[] = $id; }
    public function trackWithdrawal(int $id): void { if ($id > 0) $this->withdrawals[] = $id; }
    public function trackBankRef(string $ref): void { if ($ref !== '') $this->bankRefs[] = $ref; }
    public function trackUpload(string $relPath): void { if ($relPath !== '') $this->uploads[] = $relPath; }

    public function createUser(array $overrides = []): int
    {
        $plain = (string)($overrides['plain_password'] ?? 'TestPass123!');
        $hash = $overrides['password'] ?? password_hash($plain, PASSWORD_DEFAULT);
        $fullName = (string)($overrides['full_name'] ?? $this->uniq('user'));
        $email = strtolower((string)($overrides['email'] ?? $this->uniq('u') . '@e2e.test'));
        $phone = $overrides['phone'] ?? '0900000100';
        $role = (string)($overrides['role'] ?? 'client');
        $status = (int)($overrides['status'] ?? 1);

        $stmt = $this->pdo()->prepare(
            'INSERT INTO users (full_name, email, password, phone, role, status) VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$fullName, $email, $hash, $phone, $role, $status]);
        $id = (int)$this->pdo()->lastInsertId();
        $this->users[] = $id;
        return $id;
    }

    public function createVendor(int $userId, array $overrides = []): int
    {
        $stmt = $this->pdo()->prepare(
            'INSERT INTO vendors (user_id, shop_name, address, printer_capacity, bank_name, bank_account, bank_account_holder, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $userId,
            (string)($overrides['shop_name'] ?? $this->uniq('shop')),
            (string)($overrides['address'] ?? '123 Duong Test, Ha Noi'),
            $overrides['printer_capacity'] ?? '4 may FDM',
            $overrides['bank_name'] ?? 'Vietcombank',
            $overrides['bank_account'] ?? '001199887766',
            $overrides['bank_account_holder'] ?? 'NGUYEN TEST',
            (string)($overrides['status'] ?? 'approved'),
        ]);
        $id = (int)$this->pdo()->lastInsertId();
        $this->vendors[] = $id;
        return $id;
    }

    public function createCategory(array $overrides = []): int
    {
        $stmt = $this->pdo()->prepare(
            'INSERT INTO categories (name, slug, description, status) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([
            (string)($overrides['name'] ?? $this->uniq('cat')),
            (string)($overrides['slug'] ?? $this->slug('cat')),
            $overrides['description'] ?? 'Mo ta danh muc E2E',
            (int)($overrides['status'] ?? 1),
        ]);
        $id = (int)$this->pdo()->lastInsertId();
        $this->categories[] = $id;
        return $id;
    }

    public function createMaterial(int $vendorId, array $overrides = []): int
    {
        $stmt = $this->pdo()->prepare(
            'INSERT INTO materials (vendor_id, name, price_per_cm3, colors, status) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $vendorId,
            (string)($overrides['name'] ?? $this->uniq('mat')),
            $overrides['price_per_cm3'] ?? 3500.00,
            $overrides['colors'] ?? 'Trang, Den',
            (int)($overrides['status'] ?? 1),
        ]);
        $id = (int)$this->pdo()->lastInsertId();
        $this->materials[] = $id;
        return $id;
    }

    public function createProduct(int $vendorId, int $categoryId, int $materialId, array $overrides = []): int
    {
        $stmt = $this->pdo()->prepare(
            'INSERT INTO products (vendor_id, category_id, material_id, name, price, stock, dimensions, preview_file, status, deleted_at, shipping_weight_grams, shipping_length_cm, shipping_width_cm, shipping_height_cm)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $vendorId,
            $categoryId,
            $materialId,
            (string)($overrides['name'] ?? $this->uniq('prod')),
            $overrides['price'] ?? 150000.00,
            (int)($overrides['stock'] ?? 10),
            $overrides['dimensions'] ?? '100 x 100 x 100 mm',
            $overrides['preview_file'] ?? null,
            (string)($overrides['status'] ?? 'active'),
            $overrides['deleted_at'] ?? null,
            array_key_exists('shipping_weight_grams', $overrides) ? $overrides['shipping_weight_grams'] : 300,
            array_key_exists('shipping_length_cm', $overrides) ? $overrides['shipping_length_cm'] : 15,
            array_key_exists('shipping_width_cm', $overrides) ? $overrides['shipping_width_cm'] : 12,
            array_key_exists('shipping_height_cm', $overrides) ? $overrides['shipping_height_cm'] : 10,
        ]);
        $id = (int)$this->pdo()->lastInsertId();
        $this->products[] = $id;
        return $id;
    }

    public function createProductImage(int $productId, string $imagePath): void
    {
        $stmt = $this->pdo()->prepare(
            'INSERT INTO product_images (product_id, image_path) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE image_path = VALUES(image_path)'
        );
        $stmt->execute([$productId, $imagePath]);
        $this->trackProduct($productId);
        if (str_starts_with($imagePath, 'uploads/products/')) {
            $this->uploads[] = $imagePath;
        }
    }

    public function createOrder(int $userId, int $vendorId, array $overrides = []): int
    {
        $this->seq++;
        $defaultCode = strtoupper(substr('E2E' . $this->runId . $this->seq . bin2hex(random_bytes(3)), 0, 24));
        $stmt = $this->pdo()->prepare(
            'INSERT INTO orders (order_code, user_id, vendor_id, receiver_name, receiver_phone, shipping_address, total_amount, payment_method, order_status, shipping_fee, shipping_service_code, completed_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            (string)($overrides['order_code'] ?? $defaultCode),
            $userId,
            $vendorId,
            (string)($overrides['receiver_name'] ?? 'Nguoi Nhan E2E'),
            (string)($overrides['receiver_phone'] ?? '0912345678'),
            (string)($overrides['shipping_address'] ?? '123 Pho Hue, Hai Ba Trung, Ha Noi'),
            $overrides['total_amount'] ?? 200000.00,
            (string)($overrides['payment_method'] ?? 'cod'),
            (string)($overrides['order_status'] ?? 'pending'),
            $overrides['shipping_fee'] ?? 25000.00,
            $overrides['shipping_service_code'] ?? 'VCN',
            $overrides['completed_at'] ?? null,
        ]);
        $id = (int)$this->pdo()->lastInsertId();
        $this->orders[] = $id;
        return $id;
    }

    public function createOrderItem(int $orderId, ?int $productId, array $overrides = []): int
    {
        $stmt = $this->pdo()->prepare(
            'INSERT INTO order_items (order_id, product_id, custom_quote_id, quantity, unit_price) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $orderId,
            $productId,
            $overrides['custom_quote_id'] ?? null,
            (int)($overrides['quantity'] ?? 1),
            $overrides['unit_price'] ?? 175000.00,
        ]);
        $this->trackOrder($orderId);
        return (int)$this->pdo()->lastInsertId();
    }

    public function createOrderPayment(int $orderId, array $overrides = []): void
    {
        $stmt = $this->pdo()->prepare(
            'INSERT INTO order_payments (order_id, status, payment_provider, bank_name, bank_account, bank_account_holder, submitted_at, reviewed_at, reviewed_by, review_note)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $orderId,
            (string)($overrides['status'] ?? 'unpaid'),
            (string)($overrides['payment_provider'] ?? 'manual'),
            $overrides['bank_name'] ?? 'Vietcombank',
            $overrides['bank_account'] ?? '001199887766',
            $overrides['bank_account_holder'] ?? 'NGUYEN TEST',
            $overrides['submitted_at'] ?? null,
            $overrides['reviewed_at'] ?? null,
            $overrides['reviewed_by'] ?? null,
            $overrides['review_note'] ?? null,
        ]);
        $this->trackOrder($orderId);
    }

    public function createVendorEarning(int $orderId, int $vendorId, int $grossAmount, array $overrides = []): void
    {
        $fee = (int)($overrides['platform_fee'] ?? intdiv($grossAmount * 5 + 50, 100));
        $net = (int)($overrides['net_amount'] ?? ($grossAmount - $fee));
        $stmt = $this->pdo()->prepare(
            'INSERT INTO vendor_earnings (order_id, vendor_id, gross_amount, platform_fee, net_amount, status, eligible_at, paid_at, payout_reference)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $orderId,
            $vendorId,
            $grossAmount,
            $fee,
            $net,
            (string)($overrides['status'] ?? 'held'),
            $overrides['eligible_at'] ?? null,
            $overrides['paid_at'] ?? null,
            $overrides['payout_reference'] ?? null,
        ]);
        $this->trackOrder($orderId);
        $this->trackVendor($vendorId);
    }

    public function createVendorOrderSettlement(int $orderId, int $amount, int $adminId, ?string $bankReference = null): void
    {
        $ref = $bankReference ?? $this->uniq('STL');
        $stmt = $this->pdo()->prepare(
            'INSERT INTO vendor_order_settlements (order_id, amount, bank_reference, admin_id) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$orderId, $amount, $ref, $adminId]);
        $this->trackOrder($orderId);
        $this->trackUser($adminId);
    }

    public function createVendorPayout(int $vendorId, int $amount, array $overrides = []): int
    {
        $fee = (int)($overrides['fee'] ?? 5000);
        $transfer = (int)($overrides['transfer_amount'] ?? ($amount - $fee));
        $stmt = $this->pdo()->prepare(
            'INSERT INTO vendor_payouts (vendor_id, request_key, amount, fee, transfer_amount, bank_name, bank_account, bank_holder, status, handled_by, bank_reference, rejection_reason, resolved_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $ref = $overrides['bank_reference'] ?? null;
        $stmt->execute([
            $vendorId,
            (string)($overrides['request_key'] ?? bin2hex(random_bytes(16))),
            $amount,
            $fee,
            $transfer,
            (string)($overrides['bank_name'] ?? 'Vietcombank'),
            (string)($overrides['bank_account'] ?? '001199887766'),
            (string)($overrides['bank_holder'] ?? 'NGUYEN TEST'),
            (string)($overrides['status'] ?? 'pending'),
            $overrides['handled_by'] ?? null,
            $ref,
            $overrides['rejection_reason'] ?? null,
            $overrides['resolved_at'] ?? null,
        ]);
        $id = (int)$this->pdo()->lastInsertId();
        $this->payouts[] = $id;
        if (is_string($ref) && $ref !== '') {
            $this->bankRefs[] = $ref;
        }
        return $id;
    }

    public function createVendorPayoutLine(int $payoutId, int $orderId, int $amount): void
    {
        $stmt = $this->pdo()->prepare(
            'INSERT INTO vendor_payout_lines (payout_id, order_id, amount) VALUES (?, ?, ?)'
        );
        $stmt->execute([$payoutId, $orderId, $amount]);
        $this->trackPayout($payoutId);
        $this->trackOrder($orderId);
    }

    public function createWalletAccount(int $userId, int $balance = 0): void
    {
        $stmt = $this->pdo()->prepare(
            'INSERT INTO wallet_accounts (user_id, balance) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE balance = VALUES(balance)'
        );
        $stmt->execute([$userId, $balance]);
        $this->trackUser($userId);
    }

    public function createWalletTopup(int $userId, int $amount, array $overrides = []): int
    {
        $this->seq++;
        $orderCode = (int)($overrides['payos_order_code'] ?? (900000000 + $this->seq * 100 + random_int(1, 99)));
        $bankRef = $overrides['bank_reference'] ?? ('SEPAY:' . (9000000 + $this->seq * 10 + random_int(1, 9)));
        $stmt = $this->pdo()->prepare(
            'INSERT INTO wallet_topups (user_id, amount, status, payos_order_code, bank_reference, paid_at) VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $userId,
            $amount,
            (string)($overrides['status'] ?? 'paid'),
            $orderCode,
            $bankRef,
            $overrides['paid_at'] ?? date('Y-m-d H:i:s'),
        ]);
        $id = (int)$this->pdo()->lastInsertId();
        $this->topups[] = $id;
        return $id;
    }

    public function createWalletTransaction(
        int $userId,
        string $direction,
        int $amount,
        int $balanceAfter,
        string $type,
        string $refType,
        int $refId,
        string $desc = 'E2E tx'
    ): int {
        $stmt = $this->pdo()->prepare(
            'INSERT INTO wallet_transactions (user_id, direction, amount, balance_after, type, reference_type, reference_id, description)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$userId, $direction, $amount, $balanceAfter, $type, $refType, $refId, $desc]);
        $id = (int)$this->pdo()->lastInsertId();
        $this->walletTxIds[] = $id;
        return $id;
    }

    public function createWalletWithdrawal(int $userId, int $amount, array $overrides = []): int
    {
        $fee = (int)($overrides['fee'] ?? 5000);
        $transfer = (int)($overrides['transfer_amount'] ?? ($amount - $fee));
        $ref = $overrides['bank_reference'] ?? null;
        $stmt = $this->pdo()->prepare(
            'INSERT INTO wallet_withdrawals (user_id, request_key, amount, fee, transfer_amount, bank_name, bank_account, bank_holder, status, handled_by, bank_reference, rejection_reason, resolved_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $userId,
            (string)($overrides['request_key'] ?? bin2hex(random_bytes(16))),
            $amount,
            $fee,
            $transfer,
            (string)($overrides['bank_name'] ?? 'Techcombank'),
            (string)($overrides['bank_account'] ?? '1903000111222'),
            (string)($overrides['bank_holder'] ?? 'NGUYEN VI'),
            (string)($overrides['status'] ?? 'pending'),
            $overrides['handled_by'] ?? null,
            $ref,
            $overrides['rejection_reason'] ?? null,
            $overrides['resolved_at'] ?? null,
        ]);
        $id = (int)$this->pdo()->lastInsertId();
        $this->withdrawals[] = $id;
        if (is_string($ref) && $ref !== '') {
            $this->bankRefs[] = $ref;
        }
        $withHoldTx = $overrides['with_hold_tx'] ?? true;
        if ($withHoldTx) {
            $bal = $this->scalar('SELECT balance FROM wallet_accounts WHERE user_id = ?', [$userId]);
            $balanceAfter = $bal !== false ? (int)$bal : 0;
            $this->createWalletTransaction(
                $userId,
                'debit',
                $amount,
                $balanceAfter,
                'wallet_withdrawal',
                'wallet_withdrawals',
                $id,
                'Giữ tiền cho yêu cầu rút ví #' . $id
            );
        }
        return $id;
    }

    public function createWithdrawalBankReceipt(string $bankReference, string $sourceKind, int $sourceId): void
    {
        $stmt = $this->pdo()->prepare(
            'INSERT INTO withdrawal_bank_receipts (bank_reference, source_kind, source_id) VALUES (?, ?, ?)'
        );
        $stmt->execute([$bankReference, $sourceKind, $sourceId]);
        $this->bankRefs[] = $bankReference;
    }

    public function createCodCollection(int $orderId, int $collectedBy, string $note = 'E2E COD'): void
    {
        $stmt = $this->pdo()->prepare(
            'INSERT INTO cod_collections (order_id, collected_by, note) VALUES (?, ?, ?)'
        );
        $stmt->execute([$orderId, $collectedBy, $note]);
        $this->trackOrder($orderId);
        $this->trackUser($collectedBy);
    }

    public function createDemoPayment(array $overrides = []): int
    {
        $stmt = $this->pdo()->prepare(
            'INSERT INTO demo_payments (order_id, topup_id, provider, status, expires_at) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $overrides['order_id'] ?? null,
            $overrides['topup_id'] ?? null,
            (string)($overrides['provider'] ?? 'bank_qr'),
            (string)($overrides['status'] ?? 'pending'),
            (string)($overrides['expires_at'] ?? date('Y-m-d H:i:s', time() + 900)),
        ]);
        return (int)$this->pdo()->lastInsertId();
    }

    public function createReview(int $userId, int $productId, int $rating = 5, string $comment = 'E2E review'): int
    {
        $stmt = $this->pdo()->prepare(
            'INSERT INTO reviews (user_id, product_id, rating, comment) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$userId, $productId, $rating, $comment]);
        $id = (int)$this->pdo()->lastInsertId();
        $this->reviews[] = $id;
        return $id;
    }

    public function cleanup(): void
    {
        if ($this->pdo === null) {
            return;
        }
        $pdo = $this->pdo;
        $likePrefix = $this->escapeLike($this->prefix) . '%';
        $likeSlug = $this->escapeLike('e2e-' . $this->runId . '-') . '%';

        // 1. Discover any HTTP-created children before deleting parents.
        $userIds = $this->mergeIds($this->users, $this->fetchIds($pdo, 'SELECT id FROM users WHERE email LIKE ? ESCAPE "!"', [$likePrefix]));
        $categoryIds = $this->mergeIds(
            $this->categories,
            $this->fetchIds($pdo, 'SELECT id FROM categories WHERE slug LIKE ? ESCAPE "!" OR name LIKE ? ESCAPE "!"', [$likeSlug, $likePrefix])
        );

        $vendorIds = $this->vendors;
        $vendorIds = $this->mergeIds($vendorIds, $this->fetchIds($pdo, 'SELECT id FROM vendors WHERE shop_name LIKE ? ESCAPE "!"', [$likePrefix]));
        if ($userIds !== []) {
            $vendorIds = $this->mergeIds($vendorIds, $this->fetchIdsIn($pdo, 'SELECT id FROM vendors WHERE user_id IN', $userIds));
        }

        $materialIds = $this->materials;
        if ($vendorIds !== []) {
            $materialIds = $this->mergeIds($materialIds, $this->fetchIdsIn($pdo, 'SELECT id FROM materials WHERE vendor_id IN', $vendorIds));
        }

        $productIds = $this->mergeIds($this->products, $this->fetchIds($pdo, 'SELECT id FROM products WHERE name LIKE ? ESCAPE "!"', [$likePrefix]));
        if ($vendorIds !== []) {
            $productIds = $this->mergeIds($productIds, $this->fetchIdsIn($pdo, 'SELECT id FROM products WHERE vendor_id IN', $vendorIds));
        }
        if ($categoryIds !== []) {
            $productIds = $this->mergeIds($productIds, $this->fetchIdsIn($pdo, 'SELECT id FROM products WHERE category_id IN', $categoryIds));
        }
        if ($materialIds !== []) {
            $productIds = $this->mergeIds($productIds, $this->fetchIdsIn($pdo, 'SELECT id FROM products WHERE material_id IN', $materialIds));
        }

        $quoteIds = $this->quotes;
        if ($userIds !== []) {
            $quoteIds = $this->mergeIds($quoteIds, $this->fetchIdsIn($pdo, 'SELECT id FROM custom_quotes WHERE user_id IN', $userIds));
        }
        if ($vendorIds !== []) {
            $quoteIds = $this->mergeIds($quoteIds, $this->fetchIdsIn($pdo, 'SELECT id FROM custom_quotes WHERE vendor_id IN', $vendorIds));
        }
        if ($materialIds !== []) {
            $quoteIds = $this->mergeIds($quoteIds, $this->fetchIdsIn($pdo, 'SELECT id FROM custom_quotes WHERE material_id IN', $materialIds));
        }

        $orderIds = $this->mergeIds($this->orders, $this->fetchIds($pdo, 'SELECT id FROM orders WHERE order_code LIKE ? ESCAPE "!"', [$this->escapeLike('E2E' . $this->runId) . '%']));
        if ($userIds !== []) {
            $orderIds = $this->mergeIds($orderIds, $this->fetchIdsIn($pdo, 'SELECT id FROM orders WHERE user_id IN', $userIds));
        }
        if ($vendorIds !== []) {
            $orderIds = $this->mergeIds($orderIds, $this->fetchIdsIn($pdo, 'SELECT id FROM orders WHERE vendor_id IN', $vendorIds));
        }

        $topupIds = $this->topups;
        if ($userIds !== []) {
            $topupIds = $this->mergeIds($topupIds, $this->fetchIdsIn($pdo, 'SELECT id FROM wallet_topups WHERE user_id IN', $userIds));
        }

        $payoutIds = $this->payouts;
        if ($vendorIds !== []) {
            $payoutIds = $this->mergeIds($payoutIds, $this->fetchIdsIn($pdo, 'SELECT id FROM vendor_payouts WHERE vendor_id IN', $vendorIds));
        }
        if ($userIds !== []) {
            $payoutIds = $this->mergeIds($payoutIds, $this->fetchIdsIn($pdo, 'SELECT id FROM vendor_payouts WHERE handled_by IN', $userIds));
        }

        $withdrawalIds = $this->withdrawals;
        if ($userIds !== []) {
            $withdrawalIds = $this->mergeIds($withdrawalIds, $this->fetchIdsIn($pdo, 'SELECT id FROM wallet_withdrawals WHERE user_id IN', $userIds));
            $withdrawalIds = $this->mergeIds($withdrawalIds, $this->fetchIdsIn($pdo, 'SELECT id FROM wallet_withdrawals WHERE handled_by IN', $userIds));
        }

        // Collect bank references from payouts & withdrawals before deletion.
        $bankRefs = $this->bankRefs;
        if ($payoutIds !== []) {
            $ph = $this->placeholders($payoutIds);
            $stmt = $pdo->prepare("SELECT bank_reference FROM vendor_payouts WHERE id IN ({$ph}) AND bank_reference IS NOT NULL");
            $stmt->execute($payoutIds);
            foreach ($stmt->fetchAll(\PDO::FETCH_COLUMN) as $r) {
                $bankRefs[] = (string)$r;
            }
        }
        if ($withdrawalIds !== []) {
            $ph = $this->placeholders($withdrawalIds);
            $stmt = $pdo->prepare("SELECT bank_reference FROM wallet_withdrawals WHERE id IN ({$ph}) AND bank_reference IS NOT NULL");
            $stmt->execute($withdrawalIds);
            foreach ($stmt->fetchAll(\PDO::FETCH_COLUMN) as $r) {
                $bankRefs[] = (string)$r;
            }
        }
        $bankRefs = array_values(array_unique(array_filter($bankRefs, static fn(string $s): bool => $s !== '')));

        // 2. Collect upload paths before deleting product_images.
        $uploadPaths = $this->uploads;
        if ($productIds !== []) {
            $ph = $this->placeholders($productIds);
            $stmt = $pdo->prepare("SELECT image_path FROM product_images WHERE product_id IN ({$ph})");
            $stmt->execute($productIds);
            foreach ($stmt->fetchAll(\PDO::FETCH_COLUMN) as $img) {
                if (is_string($img) && $img !== '') {
                    $uploadPaths[] = $img;
                }
            }
        }

        // 3. Strict 23-table reverse-FK DELETEs without disabling FOREIGN_KEY_CHECKS.
        if ($bankRefs !== []) {
            $this->deleteIn($pdo, 'DELETE FROM withdrawal_bank_receipts WHERE bank_reference IN', $bankRefs);
        }
        if ($payoutIds !== []) {
            $this->deleteIn($pdo, "DELETE FROM withdrawal_bank_receipts WHERE source_kind='vendor' AND source_id IN", $payoutIds);
        }
        if ($withdrawalIds !== []) {
            $this->deleteIn($pdo, "DELETE FROM withdrawal_bank_receipts WHERE source_kind='wallet' AND source_id IN", $withdrawalIds);
        }

        $this->deleteIn($pdo, 'DELETE FROM vendor_payout_lines WHERE payout_id IN', $payoutIds);
        $this->deleteIn($pdo, 'DELETE FROM vendor_payout_lines WHERE order_id IN', $orderIds);
        $this->deleteIn($pdo, 'DELETE FROM vendor_payouts WHERE id IN', $payoutIds);

        $this->deleteIn($pdo, 'DELETE FROM vendor_order_settlements WHERE order_id IN', $orderIds);
        $this->deleteIn($pdo, 'DELETE FROM vendor_order_settlements WHERE admin_id IN', $userIds);

        $this->deleteIn($pdo, 'DELETE FROM vendor_earnings WHERE order_id IN', $orderIds);
        $this->deleteIn($pdo, 'DELETE FROM vendor_earnings WHERE vendor_id IN', $vendorIds);

        $this->deleteIn($pdo, 'DELETE FROM cod_collections WHERE order_id IN', $orderIds);
        $this->deleteIn($pdo, 'DELETE FROM cod_collections WHERE collected_by IN', $userIds);

        $this->deleteIn($pdo, 'DELETE FROM demo_payments WHERE order_id IN', $orderIds);
        $this->deleteIn($pdo, 'DELETE FROM demo_payments WHERE topup_id IN', $topupIds);

        $this->deleteIn($pdo, 'DELETE FROM payos_transactions WHERE order_id IN', $orderIds);
        $this->deleteIn($pdo, 'DELETE FROM order_payments WHERE order_id IN', $orderIds);

        $this->deleteIn($pdo, 'DELETE FROM order_items WHERE order_id IN', $orderIds);
        $this->deleteIn($pdo, 'DELETE FROM order_items WHERE product_id IN', $productIds);
        $this->deleteIn($pdo, 'DELETE FROM order_items WHERE custom_quote_id IN', $quoteIds);

        $this->deleteIn($pdo, 'DELETE FROM orders WHERE id IN', $orderIds);
        $this->deleteIn($pdo, 'DELETE FROM wallet_withdrawals WHERE id IN', $withdrawalIds);
        $this->deleteIn($pdo, 'DELETE FROM wallet_topups WHERE id IN', $topupIds);

        $this->deleteIn($pdo, 'DELETE FROM wallet_transactions WHERE id IN', $this->walletTxIds);
        $this->deleteIn($pdo, 'DELETE FROM wallet_transactions WHERE user_id IN', $userIds);
        $this->deleteIn($pdo, 'DELETE FROM wallet_accounts WHERE user_id IN', $userIds);

        $this->deleteIn($pdo, 'DELETE FROM reviews WHERE id IN', $this->reviews);
        $this->deleteIn($pdo, 'DELETE FROM reviews WHERE user_id IN', $userIds);
        $this->deleteIn($pdo, 'DELETE FROM reviews WHERE product_id IN', $productIds);

        $this->deleteIn($pdo, 'DELETE FROM custom_quotes WHERE id IN', $quoteIds);
        $this->deleteIn($pdo, 'DELETE FROM product_images WHERE product_id IN', $productIds);
        $this->deleteIn($pdo, 'DELETE FROM products WHERE id IN', $productIds);
        $this->deleteIn($pdo, 'DELETE FROM materials WHERE id IN', $materialIds);
        $this->deleteIn($pdo, 'DELETE FROM vendors WHERE id IN', $vendorIds);
        $this->deleteIn($pdo, 'DELETE FROM categories WHERE id IN', $categoryIds);
        $this->deleteIn($pdo, 'DELETE FROM users WHERE id IN', $userIds);

        // 4. Safely unlink uploaded files under uploads/products/.
        $uploadsDir = realpath($this->projectRoot . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'products');
        if ($uploadsDir !== false) {
            foreach (array_unique($uploadPaths) as $relPath) {
                $norm = str_replace('\\', '/', $relPath);
                if (!str_starts_with($norm, 'uploads/products/')) {
                    continue;
                }
                $full = realpath($this->projectRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $norm));
                if ($full !== false && is_file($full) && str_starts_with(strtolower($full), strtolower($uploadsDir . DIRECTORY_SEPARATOR))) {
                    @unlink($full);
                }
            }
        }

        // 5. Reset tracked arrays so cleanup() is idempotent.
        $this->users = [];
        $this->vendors = [];
        $this->categories = [];
        $this->materials = [];
        $this->products = [];
        $this->quotes = [];
        $this->orders = [];
        $this->reviews = [];
        $this->topups = [];
        $this->walletTxIds = [];
        $this->payouts = [];
        $this->withdrawals = [];
        $this->bankRefs = [];
        $this->uploads = [];
    }

    /**
     * @return array{host:string, port:string, name:string, user:string, pass:string}
     */
    private function resolveDbConfig(): array
    {
        $cfg = [
            'host' => '127.0.0.1',
            'port' => '3306',
            'name' => '3dprinthub_db',
            'user' => 'root',
            'pass' => '',
        ];

        $map = [
            'DB_HOST' => 'host',
            'DB_PORT' => 'port',
            'DB_NAME' => 'name',
            'DB_USER' => 'user',
            'DB_PASS' => 'pass',
        ];

        $configFile = $this->projectRoot . DIRECTORY_SEPARATOR . 'config.php';
        if (is_file($configFile)) {
            $src = file_get_contents($configFile);
            if (is_string($src)) {
                $tokens = token_get_all($src);
                $count = count($tokens);
                for ($i = 0; $i < $count; $i++) {
                    $tok = $tokens[$i];
                    // Match: const DB_HOST = '...';
                    if (is_array($tok) && $tok[0] === T_CONST) {
                        $j = $this->nextSignificant($tokens, $i + 1);
                        if ($j !== null && is_array($tokens[$j]) && $tokens[$j][0] === T_STRING && isset($map[$tokens[$j][1]])) {
                            $eq = $this->nextSignificant($tokens, $j + 1);
                            if ($eq !== null && $tokens[$eq] === '=') {
                                $valIdx = $this->nextSignificant($tokens, $eq + 1);
                                if ($valIdx !== null && is_array($tokens[$valIdx]) && $tokens[$valIdx][0] === T_CONSTANT_ENCAPSED_STRING) {
                                    $cfg[$map[$tokens[$j][1]]] = $this->unquote($tokens[$valIdx][1]);
                                }
                            }
                        }
                    }
                    // Match: define('DB_HOST', '...');
                    if (is_array($tok) && $tok[0] === T_STRING && strtolower($tok[1]) === 'define') {
                        $lp = $this->nextSignificant($tokens, $i + 1);
                        if ($lp !== null && $tokens[$lp] === '(') {
                            $kIdx = $this->nextSignificant($tokens, $lp + 1);
                            $comma = $kIdx !== null ? $this->nextSignificant($tokens, $kIdx + 1) : null;
                            $vIdx = $comma !== null ? $this->nextSignificant($tokens, $comma + 1) : null;
                            if ($kIdx !== null && $vIdx !== null && $tokens[$comma] === ','
                                && is_array($tokens[$kIdx]) && $tokens[$kIdx][0] === T_CONSTANT_ENCAPSED_STRING
                                && is_array($tokens[$vIdx]) && $tokens[$vIdx][0] === T_CONSTANT_ENCAPSED_STRING) {
                                $keyName = $this->unquote($tokens[$kIdx][1]);
                                if (isset($map[$keyName])) {
                                    $cfg[$map[$keyName]] = $this->unquote($tokens[$vIdx][1]);
                                }
                            }
                        }
                    }
                }
            }
        }

        $envMap = [
            'E2E_DB_HOST' => 'host',
            'E2E_DB_PORT' => 'port',
            'E2E_DB_NAME' => 'name',
            'E2E_DB_USER' => 'user',
            'E2E_DB_PASS' => 'pass',
        ];
        foreach ($envMap as $envKey => $cfgKey) {
            $val = getenv($envKey);
            if ($val !== false) {
                $cfg[$cfgKey] = (string)$val;
            } elseif (isset($_ENV[$envKey])) {
                $cfg[$cfgKey] = (string)$_ENV[$envKey];
            }
        }

        return $cfg;
    }

    private function nextSignificant(array $tokens, int $start): ?int
    {
        $count = count($tokens);
        for ($i = $start; $i < $count; $i++) {
            if (is_array($tokens[$i]) && in_array($tokens[$i][0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }
            return $i;
        }
        return null;
    }

    private function unquote(string $literal): string
    {
        if (strlen($literal) < 2) {
            return $literal;
        }
        $quote = $literal[0];
        $inner = substr($literal, 1, -1);
        if ($quote === "'") {
            return str_replace(["\\'", '\\\\'], ["'", '\\'], $inner);
        }
        return stripcslashes($inner);
    }

    private function escapeLike(string $s): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $s);
    }

    /**
     * @param int[] $a
     * @param int[] $b
     * @return int[]
     */
    private function mergeIds(array $a, array $b): array
    {
        return array_values(array_unique(array_filter(array_map('intval', array_merge($a, $b)), static fn(int $id): bool => $id > 0)));
    }

    /**
     * @return int[]
     */
    private function fetchIds(\PDO $pdo, string $sql, array $params): array
    {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
    }

    /**
     * @param int[] $ids
     * @return int[]
     */
    private function fetchIdsIn(\PDO $pdo, string $sqlPrefix, array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        $ph = $this->placeholders($ids);
        $stmt = $pdo->prepare("{$sqlPrefix} ({$ph})");
        $stmt->execute(array_values($ids));
        return array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
    }

    /**
     * @param array<int, int|string> $values
     */
    private function deleteIn(\PDO $pdo, string $sqlPrefix, array $values): void
    {
        $values = array_values(array_unique($values));
        if ($values === []) {
            return;
        }
        $ph = $this->placeholders($values);
        $stmt = $pdo->prepare("{$sqlPrefix} ({$ph})");
        $stmt->execute($values);
    }

    /**
     * @param array<int, mixed> $values
     */
    private function placeholders(array $values): string
    {
        return implode(',', array_fill(0, count($values), '?'));
    }
}
