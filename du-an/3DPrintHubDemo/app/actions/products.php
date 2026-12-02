<?php
declare(strict_types=1);
defined('APP_BOOTSTRAPPED') || exit;

function upload_variant_image_at(int|string $index): ?string
{
    $file = $_FILES['variant_images'] ?? [];
    $error = $file['error'][$index] ?? UPLOAD_ERR_NO_FILE;
    if ($error === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($error !== UPLOAD_ERR_OK || ($file['size'][$index] ?? 0) < 1 || $file['size'][$index] > 3 * 1024 * 1024) {
        throw new RuntimeException('Ảnh phân loại phải nhỏ hơn 3 MB.');
    }

    $tmp = $file['tmp_name'][$index];
    $type = is_uploaded_file($tmp) ? (getimagesize($tmp)['mime'] ?? '') : '';
    $extensions = ['image/jpeg'=>'jpg', 'image/png'=>'png', 'image/webp'=>'webp'];
    if (!isset($extensions[$type])) {
        throw new RuntimeException('Ảnh phân loại cần có định dạng JPG, PNG hoặc WEBP.');
    }
    $relative = 'uploads/products/var_' . bin2hex(random_bytes(10)) . '.' . $extensions[$type];
    if (!move_uploaded_file($tmp, __DIR__ . '/../../' . $relative)) {
        throw new RuntimeException('Không lưu được ảnh phân loại. Hãy kiểm tra quyền ghi thư mục uploads/products.');
    }
    return $relative;
}

function product_text(mixed $value, int $min, int $max): string
{
    $text = is_string($value) ? trim($value) : '';
    if (!preg_match('/\A.{' . $min . ',' . $max . '}\z/us', $text)) {
        throw new RuntimeException('Tên, mô tả hoặc lý do chưa đúng độ dài.');
    }
    return $text;
}

function product_stock(mixed $value): int
{
    $stock = filter_var($value, FILTER_VALIDATE_INT);
    if ($stock === false || $stock < 0 || $stock > 100000) {
        throw new RuntimeException('Tồn kho phải là số nguyên từ 0 đến 100.000.');
    }
    return $stock;
}

function get_uncategorized_id(): int
{
    global $pdo;
    $row = dbone('SELECT id, status FROM categories WHERE LOWER(name) = LOWER(?) LIMIT 1', ['Chưa phân loại']);
    if ($row) {
        if ((int)$row['status'] !== 1) {
            execsql('UPDATE categories SET status = 1 WHERE id = ?', [(int)$row['id']]);
        }
        return (int)$row['id'];
    }
    $slug = 'chua-phan-loai-' . bin2hex(random_bytes(2));
    try {
        execsql('INSERT INTO categories(name, slug, status) VALUES(?, ?, 1)', ['Chưa phân loại', 'chua-phan-loai']);
    } catch (Throwable $e) {
        execsql('INSERT INTO categories(name, slug, status) VALUES(?, ?, 1)', ['Chưa phân loại', $slug]);
    }
    return (int)$pdo->lastInsertId();
}

function resolve_or_create_category(int $categoryId, string $newCategoryName): int
{
    global $pdo;
    $cleanName = trim($newCategoryName);
    if ($cleanName !== '') {
        $len = preg_match_all('/./us', $cleanName);
        if ($len === false || $len < 2 || $len > 120) {
            throw new RuntimeException('Tên danh mục mới phải từ 2 đến 120 ký tự.');
        }
        $existing = dbone('SELECT id, status FROM categories WHERE LOWER(name) = LOWER(?) LIMIT 1', [$cleanName]);
        if ($existing) {
            if ((int)$existing['status'] !== 1) {
                execsql('UPDATE categories SET status = 1 WHERE id = ?', [(int)$existing['id']]);
            }
            return (int)$existing['id'];
        }
        $ascii = function_exists('iconv') ? (@iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $cleanName) ?: '') : '';
        $slugBase = trim(strtolower((string)preg_replace('/[^a-z0-9]+/i', '-', $ascii)), '-');
        if ($slugBase === '') {
            $slugBase = 'danh-muc';
        }
        $slug = substr($slugBase, 0, 140) . '-' . bin2hex(random_bytes(2));
        execsql('INSERT INTO categories(name, slug, status) VALUES(?, ?, 1)', [$cleanName, $slug]);
        return (int)$pdo->lastInsertId();
    }

    if ($categoryId <= 0 || !dbone('SELECT id FROM categories WHERE id=? AND status=1', [$categoryId])) {
        throw new RuntimeException('Vui lòng chọn danh mục hợp lệ hoặc tạo danh mục mới.');
    }
    return $categoryId;
}

function product_action(string $action): void
{
    global $pdo;
    $admin = str_starts_with($action, 'admin_');
    $seller = $admin ? null : approved_vendor();
    if ($admin) {
        need_role('admin');
    }
    $back = $admin ? 'admin_products' : 'vendor_products';
    $id = (int)($_POST['id'] ?? 0);

    if (in_array($action, ['vendor_category_delete', 'admin_category_delete'], true)) {
        $catId = (int)($_POST['category_id'] ?? 0);
        if ($catId <= 0) {
            throw new RuntimeException('Vui lòng chọn danh mục cần xóa.');
        }
        $cat = dbone('SELECT id, name FROM categories WHERE id=?', [$catId]);
        if (!$cat) {
            throw new RuntimeException('Danh mục không tồn tại.');
        }
        $fallbackCatId = get_uncategorized_id();
        if ($catId === $fallbackCatId) {
            throw new RuntimeException('Không thể xóa danh mục mặc định của hệ thống.');
        }
        $pdo->beginTransaction();
        try {
            execsql('UPDATE products SET category_id = ? WHERE category_id = ?', [$fallbackCatId, $catId]);
            execsql('UPDATE categories SET status = 0 WHERE id = ?', [$catId]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        flash('Đã xóa danh mục "' . $cat['name'] . '". Các sản phẩm liên quan đã được đặt về chưa phân loại.');
        $targetPage = $admin ? 'admin_product_edit' : 'vendor_product_edit';
        go($targetPage, $id > 0 ? ['id' => $id] : []);
    }

    $saving = in_array($action, ['vendor_product_save', 'admin_product_save'], true);
    $uploaded = [];

    $pdo->beginTransaction();
    try {
        $old = $id ? dbone('SELECT * FROM products WHERE id=? AND deleted_at IS NULL FOR UPDATE', [$id]) : null;
        if (($id && !$old) || (!$saving && !$old) || ($old && !$admin && (int)$old['vendor_id'] !== (int)$seller['id'])) {
            throw new RuntimeException('Sản phẩm không tồn tại hoặc bạn không có quyền chỉnh sửa.');
        }

        if (!$saving) {
            switch ($action) {
                case 'admin_product_delete':
                case 'vendor_product_delete':
                    execsql("UPDATE products SET deleted_at=NOW(),status='hidden' WHERE id=?", [$id]);
                    break;
                case 'admin_product_approve':
                    execsql("UPDATE products SET status='active',reject_reason=NULL WHERE id=?", [$id]);
                    break;
                case 'vendor_product_show':
                    execsql("UPDATE products SET status='pending',reject_reason=NULL WHERE id=?", [$id]);
                    break;
                case 'admin_product_hide':
                case 'vendor_product_hide':
                    execsql("UPDATE products SET status='hidden' WHERE id=?", [$id]);
                    break;
                case 'admin_product_reject':
                    if ($old['status'] !== 'pending') {
                        throw new RuntimeException('Chỉ từ chối duyệt sản phẩm đang chờ duyệt.');
                    }
                    $reason = product_text($_POST['reject_reason'] ?? null, 5, 255);
                    execsql("UPDATE products SET status='rejected',reject_reason=? WHERE id=?", [$reason, $id]);
                    break;
                default:
                    throw new RuntimeException('Thao tác sản phẩm không hợp lệ.');
            }
            $pdo->commit();
            flash('Đã cập nhật trạng thái sản phẩm.');
            go($back);
        }

        $vendor = $admin ? positive_int($_POST['vendor_id'] ?? 0, 2147483647) : (int)$seller['id'];
        $category = resolve_or_create_category((int)($_POST['category_id'] ?? 0), (string)($_POST['new_category_name'] ?? ''));
        $material = positive_int($_POST['material_id'] ?? 0, 2147483647);
        if (!dbone("SELECT id FROM vendors WHERE id=? AND status='approved'", [$vendor])
            || !dbone('SELECT id FROM materials WHERE id=? AND vendor_id=? AND status=1', [$material, $vendor])) {
            throw new RuntimeException('Hãy chọn gian hàng đã duyệt và vật liệu của gian hàng.');
        }
        $name = product_text($_POST['name'] ?? null, 3, 200);
        $dimensions = product_text($_POST['dimensions'] ?? '', 0, 100);
        $package = [
            positive_int($_POST['shipping_weight_grams'] ?? ($old['shipping_weight_grams'] ?? 0), 50000),
            positive_int($_POST['shipping_length_cm'] ?? ($old['shipping_length_cm'] ?? 0), 200),
            positive_int($_POST['shipping_width_cm'] ?? ($old['shipping_width_cm'] ?? 0), 200),
            positive_int($_POST['shipping_height_cm'] ?? ($old['shipping_height_cm'] ?? 0), 200),
        ];

        $oldVariants = $old ? array_column(active_product_variants($id), null, 'id') : [];
        $simple = ($_POST['simple_product'] ?? '') === '1'
            || (!isset($_POST['variants']) && isset($_POST['price'], $_POST['stock']) && !$oldVariants);
        $variants = [];
        $sameVariants = true;
        if ($simple) {
            $price = safe_price($_POST['price'] ?? 0);
            $stock = product_stock($_POST['stock'] ?? null);
        } else {
            $submitted = $_POST['variants'] ?? [];
            if (!is_array($submitted) || !$submitted) {
                throw new RuntimeException('Hãy tạo ít nhất một phân loại hoặc chọn một giá cho sản phẩm.');
            }

            $seen = [];
            $usedIds = [];
            foreach ($submitted as $idx => $row) {
                if (!is_array($row)) {
                    throw new RuntimeException('Phân loại sản phẩm không hợp lệ.');
                }
                $variantId = (int)($row['id'] ?? 0);
                if ($variantId && (!isset($oldVariants[$variantId]) || isset($usedIds[$variantId]))) {
                    throw new RuntimeException('Mã phân loại không còn hợp lệ. Hãy tải lại trang chỉnh sửa.');
                }
                $prior = $oldVariants[$variantId] ?? null;
                $vMaterial = product_text($row['material_name'] ?? null, 1, 80);
                $color = product_text($row['color'] ?? null, 1, 60);
                $size = product_text($row['size_label'] ?? null, 1, 80);
                $vPrice = safe_price($row['price'] ?? 0);
                $vStock = product_stock($row['stock'] ?? null);
                $combo = json_encode([$vMaterial, $color, $size], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
                $combo = function_exists('mb_strtolower') ? mb_strtolower($combo, 'UTF-8') : strtolower($combo);
                if (isset($seen[$combo])) {
                    throw new RuntimeException('Có hai phân loại trùng vật liệu, màu và kích thước.');
                }
                $seen[$combo] = true;
                $usedIds[$variantId] = true;

                $image = upload_variant_image_at($idx);
                if ($image) {
                    $uploaded[] = $image;
                }
                $variants[] = [
                    'id'=>$variantId, 'material'=>$vMaterial, 'color'=>$color, 'size'=>$size,
                    'price'=>$vPrice, 'stock'=>$vStock, 'image'=>$image ?? $prior['image_path'] ?? null,
                ];
                $sameVariants = $sameVariants && $prior && !$image
                    && $prior['material_name'] === $vMaterial && $prior['color'] === $color
                    && $prior['size_label'] === $size && (float)$prior['price'] === (float)$vPrice;
            }
            $price = min(array_column($variants, 'price'));
            $stock = array_sum(array_column($variants, 'stock'));
        }
        if ($stock > 2147483647) {
            throw new RuntimeException('Tổng tồn kho vượt giới hạn.');
        }

        $mainImage = upload_image();
        if ($mainImage) {
            $uploaded[] = $mainImage;
        }
        $stockOnly = $old && $old['status'] === 'active' && !$mainImage && $sameVariants
            && count($oldVariants) === count($variants)
            && $old['name'] === $name && (string)$old['dimensions'] === $dimensions
            && (int)$old['category_id'] === $category && (int)$old['material_id'] === $material
            && (float)$old['price'] === (float)$price
            && $package === [(int)$old['shipping_weight_grams'], (int)$old['shipping_length_cm'],
                (int)$old['shipping_width_cm'], (int)$old['shipping_height_cm']];
        $status = ($admin || $stockOnly) ? 'active' : 'pending';
        $values = [$vendor, $category, $material, $name, $price, $stock, $dimensions, ...$package, $status];

        if ($id) {
            execsql('UPDATE products SET vendor_id=?,category_id=?,material_id=?,name=?,price=?,stock=?,dimensions=?,
                     shipping_weight_grams=?,shipping_length_cm=?,shipping_width_cm=?,shipping_height_cm=?,
                     status=?,reject_reason=NULL WHERE id=?', [...$values, $id]);
        } else {
            execsql('INSERT INTO products(vendor_id,category_id,material_id,name,price,stock,dimensions,
                     shipping_weight_grams,shipping_length_cm,shipping_width_cm,shipping_height_cm,status)
                     VALUES(?,?,?,?,?,?,?,?,?,?,?,?)', $values);
            $id = (int)$pdo->lastInsertId();
        }

        $kept = [];
        foreach ($variants as $variant) {
            $params = [$variant['material'],$variant['color'],$variant['size'],$variant['price'],$variant['stock'],$variant['image']];
            if ($variant['id']) {
                execsql('UPDATE product_variants SET material_name=?,color=?,size_label=?,price=?,stock=?,image_path=?
                         WHERE id=? AND product_id=?', [...$params, $variant['id'], $id]);
                $kept[] = $variant['id'];
            } else {
                execsql('INSERT INTO product_variants(product_id,material_name,color,size_label,price,stock,image_path)
                         VALUES(?,?,?,?,?,?,?)', [$id, ...$params]);
                $kept[] = (int)$pdo->lastInsertId();
            }
        }
        foreach (array_diff(array_keys($oldVariants), $kept) as $removedId) {
            execsql('UPDATE product_variants SET active=0 WHERE id=? AND product_id=?', [$removedId, $id]);
        }
        if ($mainImage) {
            execsql('INSERT INTO product_images(product_id,image_path) VALUES(?,?)
                     ON DUPLICATE KEY UPDATE image_path=VALUES(image_path)', [$id, $mainImage]);
        }
        $pdo->commit();
        flash($status === 'pending' ? 'Đã lưu sản phẩm và gửi chờ duyệt.' : 'Đã lưu sản phẩm.');
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        foreach ($uploaded as $path) {
            if (is_file(__DIR__ . '/../../' . $path)) {
                unlink(__DIR__ . '/../../' . $path);
            }
        }
        throw $error;
    }
    go($back);
}
