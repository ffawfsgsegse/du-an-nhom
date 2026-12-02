<?php

declare(strict_types=1);
defined('APP_BOOTSTRAPPED') || exit;

function upload_variant_image_at(int|string $idx): ?string
{
    if (empty($_FILES['variant_images']['name'][$idx])) {
        return null;
    }
    $err = $_FILES['variant_images']['error'][$idx] ?? UPLOAD_ERR_NO_FILE;
    if ($err === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($err !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Lỗi tải lên ảnh biến thể.');
    }
    $size = (int)($_FILES['variant_images']['size'][$idx] ?? 0);
    if ($size <= 0 || $size > 3 * 1024 * 1024) {
        throw new RuntimeException('Ảnh biến thể vượt quá 3MB.');
    }
    $tmp = $_FILES['variant_images']['tmp_name'][$idx];
    $mime = mime_content_type($tmp);
    $extMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($extMap[$mime])) {
        throw new RuntimeException('Ảnh biến thể chỉ hỗ trợ JPG, PNG hoặc WEBP.');
    }
    $dir = __DIR__ . '/../../uploads/products';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    $filename = 'var_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $extMap[$mime];
    if (!move_uploaded_file($tmp, $dir . '/' . $filename)) {
        throw new RuntimeException('Không thể lưu ảnh biến thể.');
    }
    return 'uploads/products/' . $filename;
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
    try {
        execsql('INSERT INTO categories(name, slug, status) VALUES(?, ?, 1)', ['Chưa phân loại', 'chua-phan-loai']);
    } catch (Throwable $e) {
        execsql('INSERT INTO categories(name, status) VALUES(?, 1)', ['Chưa phân loại']);
    }
    return (int)$pdo->lastInsertId();
}

function resolve_or_create_category(int $categoryId, string $newCategoryName): int
{
    global $pdo;
    $cleanName = trim($newCategoryName);
    if ($cleanName !== '') {
        if (mb_strlen($cleanName) < 2 || mb_strlen($cleanName) > 120) {
            throw new RuntimeException('Tên danh mục mới phải từ 2 đến 120 ký tự.');
        }
        $existing = dbone('SELECT id, status FROM categories WHERE LOWER(name) = LOWER(?) LIMIT 1', [$cleanName]);
        if ($existing) {
            if ((int)$existing['status'] !== 1) {
                execsql('UPDATE categories SET status = 1 WHERE id = ?', [(int)$existing['id']]);
            }
            return (int)$existing['id'];
        }
        $slugBase = preg_replace('/[^a-z0-9]+/i', '-', iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $cleanName) ?: '');
        $slugBase = trim(strtolower((string)$slugBase), '-');
        if ($slugBase === '') {
            $slugBase = 'danh-muc';
        }
        $slug = $slugBase . '-' . bin2hex(random_bytes(2));

        try {
            execsql('INSERT INTO categories(name, slug, status) VALUES(?, ?, 1)', [$cleanName, $slug]);
        } catch (Throwable $e) {
            execsql('INSERT INTO categories(name, status) VALUES(?, 1)', [$cleanName]);
        }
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
    $seller = null;
    if ($admin) need_role('admin');
    else $seller = approved_vendor();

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
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
        flash('Đã xóa danh mục "' . $cat['name'] . '". Các sản phẩm liên quan đã được đặt về chưa phân loại.');
        $targetPage = $admin ? ($id > 0 ? 'admin_product_edit' : 'admin_product_edit') : ($id > 0 ? 'vendor_product_edit' : 'vendor_product_edit');
        go($targetPage, $id > 0 ? ['id' => $id] : []);
    }

    if (in_array($action, ['vendor_product_delete', 'admin_product_delete'], true)) {
        $p = dbone('SELECT * FROM products WHERE id=? AND deleted_at IS NULL', [$id]);
        if (!$p || (!$admin && (int)$p['vendor_id'] !== (int)$seller['id'])) throw new RuntimeException('Không tìm thấy sản phẩm có quyền quản lý.');
        execsql('UPDATE products SET deleted_at=NOW(),status="hidden" WHERE id=?', [$id]);
        flash('Đã xóa mềm sản phẩm. Dữ liệu đơn hàng được giữ lại.');
        go($admin ? 'admin_products' : 'vendor_products');
    }

    if (in_array($action, ['admin_product_approve', 'admin_product_hide', 'vendor_product_hide', 'vendor_product_show'], true)) {
        $p = dbone('SELECT * FROM products WHERE id=? AND deleted_at IS NULL', [$id]);
        if (!$p || (!$admin && (int)$p['vendor_id'] !== (int)$seller['id'])) throw new RuntimeException('Không tìm thấy sản phẩm có quyền xử lý.');
        if ($action === 'admin_product_approve') {
            execsql('UPDATE products SET status="active", reject_reason=NULL WHERE id=?', [$id]);
        } elseif ($action === "vendor_product_show") {
            execsql("UPDATE products SET status='pending', reject_reason=NULL WHERE id=?", [$id]);
        } else {
            execsql('UPDATE products SET status="hidden" WHERE id=?', [$id]);
        }
        flash('Đã cập nhật trạng thái sản phẩm.');
        go($admin ? 'admin_products' : 'vendor_products');
    }

    if ($action === 'admin_product_reject') {
        $p = dbone('SELECT * FROM products WHERE id=? AND deleted_at IS NULL', [$id]);
        if (!$p) throw new RuntimeException('Không tìm thấy sản phẩm.');
        $reason = trim((string)($_POST['reject_reason'] ?? ''));
        if (strlen($reason) < 5 || strlen($reason) > 255) {
            throw new RuntimeException('Vui lòng nhập lý do từ chối rõ ràng (5–255 ký tự).');
        }
        execsql('UPDATE products SET status="rejected", reject_reason=? WHERE id=?', [$reason, $id]);
        flash('Đã từ chối sản phẩm và gửi lý do cho người bán.');
        go('admin_products');
    }

    if (in_array($action, ['vendor_product_save', 'admin_product_save'], true)) {
        $vendor = $admin ? positive_int($_POST['vendor_id'] ?? 0) : (int)$seller['id'];
        $name = trim((string)($_POST['name'] ?? ''));
        $rawCategoryId = (int)($_POST['category_id'] ?? 0);
        $newCategoryName = trim((string)($_POST['new_category_name'] ?? ''));
        $material = positive_int($_POST['material_id'] ?? 0);
        $dimensions = trim((string)($_POST['dimensions'] ?? ''));

        $weightGram = (int)($_POST['weight_gram'] ?? 0);
        $pkgLength = (float)($_POST['pkg_length'] ?? 0);
        $pkgWidth = (float)($_POST['pkg_width'] ?? 0);
        $pkgHeight = (float)($_POST['pkg_height'] ?? 0);

        if (strlen($name) < 3 || strlen($name) > 200 || strlen($dimensions) > 100) {
            throw new RuntimeException('Tên hoặc kích thước sản phẩm không hợp lệ.');
        }
        if ($weightGram < 1 || $weightGram > 50000 || $pkgLength <= 0 || $pkgLength > 200 || $pkgWidth <= 0 || $pkgWidth > 200 || $pkgHeight <= 0 || $pkgHeight > 200) {
            throw new RuntimeException('Cân nặng (1–50.000g) và kích thước đóng gói Dài × Rộng × Cao (1–200cm) không hợp lệ.');
        }
        if (!dbone('SELECT id FROM vendors WHERE id=? AND status="approved"', [$vendor])) throw new RuntimeException('Gian hàng chưa được duyệt.');
        $category = resolve_or_create_category($rawCategoryId, $newCategoryName);
        if (!dbone('SELECT id FROM materials WHERE id=? AND vendor_id=? AND status=1', [$material, $vendor])) throw new RuntimeException('Vật liệu không thuộc gian hàng đã chọn.');

        $rawVariants = $_POST['variants'] ?? [];
        if (!is_array($rawVariants) || count($rawVariants) < 1) {
            throw new RuntimeException('Sản phẩm phải có ít nhất 1 phân loại thuộc tính.');
        }

        $cleanVariants = [];
        $seenCombos = [];
        $hasNewVariantImage = false;
        foreach ($rawVariants as $idx => $row) {
            $vMat = trim((string)($row['material_name'] ?? ''));
            $vCol = trim((string)($row['color'] ?? ''));
            $vSize = trim((string)($row['size_label'] ?? 'Tiêu chuẩn'));
            $vPrice = safe_price($row['price'] ?? 0);
            $vStock = (int)($row['stock'] ?? -1);
            $vId = (int)($row['id'] ?? 0);
            $existingImg = trim((string)($row['existing_image'] ?? ''));

            if (strlen($vMat) < 1 || strlen($vMat) > 80 || strlen($vCol) < 1 || strlen($vCol) > 60 || strlen($vSize) < 1 || strlen($vSize) > 80) {
                throw new RuntimeException('Vật liệu, màu sắc và kích thước của từng phân loại không được để trống.');
            }
            if ($vStock < 0 || $vStock > 100000) {
                throw new RuntimeException('Tồn kho của phân loại không hợp lệ.');
            }

            $comboKey = mb_strtolower($vMat . '|' . $vCol . '|' . $vSize);
            if (isset($seenCombos[$comboKey])) {
                throw new RuntimeException("Phân loại '{$vMat} - {$vCol} - {$vSize}' bị trùng lặp.");
            }
            $seenCombos[$comboKey] = true;

            $uploadedVarImg = upload_variant_image_at($idx);
            if ($uploadedVarImg) {
                $hasNewVariantImage = true;
            }
            $finalVarImg = $uploadedVarImg ?: ($existingImg !== '' ? $existingImg : null);

            $cleanVariants[] = [
                'id' => $vId,
                'material_name' => $vMat,
                'color' => $vCol,
                'size_label' => $vSize,
                'price' => $vPrice,
                'stock' => $vStock,
                'image_path' => $finalVarImg,
            ];
        }

        $minPrice = min(array_column($cleanVariants, 'price'));
        $totalStock = array_sum(array_column($cleanVariants, 'stock'));

        $old = null;
        if ($id) {
            $old = dbone('SELECT * FROM products WHERE id=? AND deleted_at IS NULL', [$id]);
            if (!$old || (!$admin && (int)$old['vendor_id'] !== (int)$vendor)) throw new RuntimeException('Không được sửa sản phẩm của gian hàng khác.');
        }

        $image = upload_image();

        $nextStatus = $admin ? 'active' : 'pending';
        $nextRejectReason = null;

        if (!$admin && $old && $old['status'] === 'active' && !$image && !$hasNewVariantImage) {
            $coreUnchanged = (
                $old['name'] === $name &&
                (int)$old['category_id'] === $category &&
                (int)$old['material_id'] === $material &&
                (float)$old['price'] === (float)$minPrice
            );

            if ($coreUnchanged) {
                $oldVariants = dball('SELECT id, material_name, color, size_label, price FROM product_variants WHERE product_id=? ORDER BY id ASC', [$id]);
                if (count($oldVariants) === count($cleanVariants)) {
                    $oldMap = [];
                    foreach ($oldVariants as $ov) {
                        $oldMap[(int)$ov['id']] = $ov;
                    }
                    $variantsCoreSame = true;
                    foreach ($cleanVariants as $cv) {
                        $vid = $cv['id'];
                        if ($vid <= 0 || !isset($oldMap[$vid])) {
                            $variantsCoreSame = false;
                            break;
                        }
                        $ov = $oldMap[$vid];
                        if (
                            $ov['material_name'] !== $cv['material_name'] ||
                            $ov['color'] !== $cv['color'] ||
                            $ov['size_label'] !== $cv['size_label'] ||
                            (float)$ov['price'] !== (float)$cv['price']
                        ) {
                            $variantsCoreSame = false;
                            break;
                        }
                    }
                    if ($variantsCoreSame) {
                        $nextStatus = 'active';
                    }
                }
            }
        }

        $pdo->beginTransaction();
        try {
            if ($id) {
                execsql(
                    'UPDATE products SET vendor_id=?,category_id=?,material_id=?,name=?,price=?,stock=?,dimensions=?,weight_gram=?,pkg_length=?,pkg_width=?,pkg_height=?,status=?,reject_reason=? WHERE id=?',
                    [$vendor, $category, $material, $name, $minPrice, $totalStock, $dimensions, $weightGram, $pkgLength, $pkgWidth, $pkgHeight, $nextStatus, $nextRejectReason, $id]
                );
            } elseif ($action === "vendor_product_show") {
            execsql("UPDATE products SET status='pending', reject_reason=NULL WHERE id=?", [$id]);
        } else {
                execsql(
                    'INSERT INTO products(vendor_id,category_id,material_id,name,price,stock,dimensions,weight_gram,pkg_length,pkg_width,pkg_height,status,reject_reason) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)',
                    [$vendor, $category, $material, $name, $minPrice, $totalStock, $dimensions, $weightGram, $pkgLength, $pkgWidth, $pkgHeight, $nextStatus, null]
                );
                $id = (int)$pdo->lastInsertId();
            }

            $keepIds = [];
            foreach ($cleanVariants as $cv) {
                if ($cv['id'] > 0 && dbone('SELECT id FROM product_variants WHERE id=? AND product_id=?', [$cv['id'], $id])) {
                    execsql(
                        'UPDATE product_variants SET material_name=?, color=?, size_label=?, price=?, stock=?, image_path=? WHERE id=? AND product_id=?',
                        [$cv['material_name'], $cv['color'], $cv['size_label'], $cv['price'], $cv['stock'], $cv['image_path'], $cv['id'], $id]
                    );
                    $keepIds[] = $cv['id'];
                } elseif ($action === "vendor_product_show") {
            execsql("UPDATE products SET status='pending', reject_reason=NULL WHERE id=?", [$id]);
        } else {
                    execsql(
                        'INSERT INTO product_variants(product_id, material_name, color, size_label, price, stock, image_path) VALUES(?,?,?,?,?,?,?)',
                        [$id, $cv['material_name'], $cv['color'], $cv['size_label'], $cv['price'], $cv['stock'], $cv['image_path']]
                    );
                    $keepIds[] = (int)$pdo->lastInsertId();
                }
            }

            if ($keepIds) {
                $placeholders = implode(',', array_fill(0, count($keepIds), '?'));
                execsql("DELETE FROM product_variants WHERE product_id=? AND id NOT IN ($placeholders)", array_merge([$id], $keepIds));
            }

            if ($image) {
                execsql('INSERT INTO product_images(product_id,image_path) VALUES(?,?) ON DUPLICATE KEY UPDATE image_path=VALUES(image_path)', [$id, $image]);
            }

            $pdo->commit();
            if ($admin) {
                flash('Đã lưu sản phẩm, thông số vận chuyển & thuộc tính.');
            } elseif ($nextStatus === 'active') {
                flash('Đã cập nhật tồn kho sản phẩm (có hiệu lực ngay, không cần chờ duyệt lại).');
            } elseif ($action === "vendor_product_show") {
            execsql("UPDATE products SET status='pending', reject_reason=NULL WHERE id=?", [$id]);
        } else {
                flash('Đã gửi thay đổi sản phẩm chờ Admin duyệt.');
            }
            go($admin ? 'admin_products' : 'vendor_products');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ($image && is_file(__DIR__ . '/../../' . $image)) unlink(__DIR__ . '/../../' . $image);
            throw $e;
        }
    }
    throw new RuntimeException('Thao tác sản phẩm không hợp lệ.');
}
