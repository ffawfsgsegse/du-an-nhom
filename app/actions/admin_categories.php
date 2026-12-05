<?php
declare(strict_types=1);
defined('APP_BOOTSTRAPPED') || exit;

function admin_category_action(string $action): void
{
    global $pdo;
    need_role('admin');
    $returnTo = is_string($_POST['return_to'] ?? null)
        ? $_POST['return_to']
        : (is_string($_POST['redirect'] ?? null) ? $_POST['redirect'] : '');
    $returnDetail = ($returnTo === 'detail');

    if ($action === 'admin_category_save') {
        $rawId = $_POST['id'] ?? '';
        if (is_int($rawId)) {
            $rawId = (string)$rawId;
        }
        if (!is_string($rawId)) {
            throw new RuntimeException('Mã danh mục không hợp lệ.');
        }
        $rawId = trim($rawId);
        if ($rawId === '' || $rawId === '0') {
            $id = 0;
        } else {
            $parsedId = filter_var($rawId, FILTER_VALIDATE_INT);
            if ($parsedId === false || $parsedId < 1) {
                throw new RuntimeException('Mã danh mục không hợp lệ.');
            }
            $id = (int)$parsedId;
        }
        $rawName = $_POST['name'] ?? '';
        $rawSlug = $_POST['slug'] ?? '';
        $rawDesc = $_POST['description'] ?? '';
        if (!is_string($rawName) || !is_string($rawSlug) || !is_string($rawDesc)) {
            throw new RuntimeException('Dữ liệu danh mục không hợp lệ.');
        }
        $name = trim($rawName);
        $slug = strtolower(trim($rawSlug));
        $description = trim($rawDesc);

        if (utf8_len($name) < 3 || utf8_len($name) > 120) {
            throw new RuntimeException('Tên danh mục phải từ 3 đến 120 ký tự.');
        }
        if (!preg_match('/^[a-z0-9-]{3,150}$/', $slug) || trim($slug, '-') === '') {
            throw new RuntimeException('Slug không hợp lệ (3–150 ký tự gồm chữ thường a-z, số 0-9 và dấu gạch nối).');
        }
        if (utf8_len($description) > 2000) {
            throw new RuntimeException('Mô tả danh mục tối đa 2000 ký tự.');
        }

        $existing = null;
        if ($id > 0) {
            $existing = dbone('SELECT id, status FROM categories WHERE id = ?', [$id]);
            if (!$existing) {
                throw new RuntimeException('Không tìm thấy danh mục cần cập nhật.');
            }
        }

        if (array_key_exists('status', $_POST)) {
            $statusInput = $_POST['status'];
            if (is_int($statusInput)) {
                $statusInput = (string)$statusInput;
            }
            if (!is_string($statusInput)) {
                throw new RuntimeException('Trạng thái danh mục không hợp lệ.');
            }
            $rawStatus = trim($statusInput);
            if (!in_array($rawStatus, ['0', '1'], true)) {
                throw new RuntimeException('Trạng thái danh mục không hợp lệ.');
            }
            $status = (int)$rawStatus;
        } else {
            $status = $existing ? (int)$existing['status'] : 1;
        }

        $dup = dbone('SELECT id FROM categories WHERE slug = ? AND id <> ?', [$slug, $id]);
        if ($dup) {
            throw new RuntimeException("Slug \"$slug\" đã tồn tại. Vui lòng chọn slug khác.");
        }

        try {
            if ($id > 0) {
                execsql('UPDATE categories SET name=?, slug=?, description=?, status=? WHERE id=?', [$name, $slug, $description, $status, $id]);
            } else {
                execsql('INSERT INTO categories(name, slug, description, status) VALUES(?,?,?,?)', [$name, $slug, $description, $status]);
            }
        } catch (PDOException $e) {
            if ((string)$e->getCode() === '23000') {
                throw new RuntimeException("Slug \"$slug\" đã tồn tại. Vui lòng chọn slug khác.");
            }
            throw $e;
        }

        flash($id > 0 ? 'Đã cập nhật danh mục.' : 'Đã thêm danh mục mới.');
        if ($returnDetail && $id > 0) {
            go('admin_category_detail', ['id' => $id]);
        }
        go('admin_categories');
    }

    if ($action === 'admin_category_toggle') {
        $rawId = $_POST['id'] ?? 0;
        if (!is_string($rawId) && !is_int($rawId)) {
            throw new RuntimeException('Mã danh mục không hợp lệ.');
        }
        $id = positive_int($rawId);
        $cat = dbone('SELECT id, status FROM categories WHERE id = ?', [$id]);
        if (!$cat) {
            throw new RuntimeException('Không tìm thấy danh mục.');
        }
        $nextStatus = (int)$cat['status'] ? 0 : 1;
        execsql('UPDATE categories SET status = ? WHERE id = ?', [$nextStatus, $id]);
        flash($nextStatus === 1 ? 'Đã bật hiển thị danh mục.' : 'Đã ẩn danh mục.');
        if ($returnDetail) {
            go('admin_category_detail', ['id' => $id]);
        }
        go('admin_categories');
    }

    if ($action === 'admin_category_delete') {
        $rawId = $_POST['id'] ?? 0;
        if (!is_string($rawId) && !is_int($rawId)) {
            throw new RuntimeException('Mã danh mục không hợp lệ.');
        }
        $id = positive_int($rawId);
        $pdo->beginTransaction();
        try {
            $cat = dbone('SELECT id, name FROM categories WHERE id = ? FOR UPDATE', [$id]);
            if (!$cat) {
                $pdo->rollBack();
                throw new RuntimeException('Không tìm thấy danh mục cần xóa.');
            }
            $counts = dbone(
                'SELECT COUNT(*) AS total_products,
                        COALESCE(SUM(CASE WHEN deleted_at IS NULL THEN 1 ELSE 0 END), 0) AS active_products
                 FROM products WHERE category_id = ?',
                [$id]
            );
            $totalProducts = (int)($counts['total_products'] ?? 0);
            $activeProducts = (int)($counts['active_products'] ?? 0);
            if ($totalProducts > 0) {
                $pdo->rollBack();
                throw new RuntimeException(
                    "Không thể xóa danh mục \"{$cat['name']}\" vì còn {$totalProducts} sản phẩm liên kết ({$activeProducts} đang hoạt động). Hãy ẩn danh mục (Đang ẩn) hoặc chuyển sản phẩm sang danh mục khác trước."
                );
            }
            execsql('DELETE FROM categories WHERE id = ?', [$id]);
            $pdo->commit();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ((string)$e->getCode() === '23000') {
                throw new RuntimeException('Không thể xóa danh mục vì vẫn còn sản phẩm liên kết.');
            }
            throw $e;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        flash("Đã xóa vĩnh viễn danh mục \"{$cat['name']}\".");
        go('admin_categories');
    }

    throw new RuntimeException('Thao tác danh mục không hợp lệ.');
}
