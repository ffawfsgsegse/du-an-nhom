<?php
declare(strict_types=1);
defined('APP_BOOTSTRAPPED') || exit;

function admin_vendor_action(string $action): void
{
    global $pdo;
    need_role('admin');
    $returnTo = is_string($_POST['return_to'] ?? null) ? $_POST['return_to'] : '';
    $returnDetail = ($returnTo === 'detail');

    if ($action === 'admin_vendor_review') {
        $rawId = $_POST['id'] ?? 0;
        if (!is_string($rawId) && !is_int($rawId)) {
            throw new RuntimeException('Mã gian hàng không hợp lệ.');
        }
        $id = positive_int($rawId);
        $rawStatus = $_POST['status'] ?? '';
        if (!is_string($rawStatus)) {
            throw new RuntimeException('Trạng thái duyệt không hợp lệ.');
        }
        $status = trim($rawStatus);
        if (!in_array($status, ['approved', 'rejected'], true)) {
            throw new RuntimeException('Trạng thái duyệt không hợp lệ.');
        }

        $pdo->beginTransaction();
        try {
            $vendor = dbone('SELECT * FROM vendors WHERE id = ? FOR UPDATE', [$id]);
            if (!$vendor) {
                $pdo->rollBack();
                throw new RuntimeException('Không tìm thấy gian hàng.');
            }
            execsql('UPDATE vendors SET status = ? WHERE id = ?', [$status, $id]);
            if ($status === 'approved') {
                execsql("UPDATE users SET role = 'vendor' WHERE id = ? AND role = 'client'", [(int)$vendor['user_id']]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        if (function_exists('notify_user')) {
            notify_user(
                (int)$vendor['user_id'],
                $status === 'approved' ? 'Gian hàng "' . $vendor['shop_name'] . '" đã được duyệt' : 'Hồ sơ gian hàng "' . $vendor['shop_name'] . '" bị từ chối',
                $status === 'approved' ? 'Bạn đã có thể truy cập Kênh bán hàng để đăng sản phẩm và nhận báo giá in 3D.' : 'Vui lòng kiểm tra lại thông tin hồ sơ hoặc liên hệ quản trị viên.',
                $status === 'approved' ? 'index.php?page=vendor_dashboard' : 'index.php?page=apply'
            );
        }
        flash($status === 'approved' ? 'Đã phê duyệt gian hàng.' : 'Đã từ chối gian hàng.');
        if ($returnDetail) {
            go('admin_vendor_detail', ['id' => $id]);
        }
        go('admin_vendors');
    }

    if ($action === 'admin_vendor_save') {
        $rawId = $_POST['id'] ?? '';
        if (is_int($rawId)) {
            $rawId = (string)$rawId;
        }
        if (!is_string($rawId)) {
            throw new RuntimeException('Mã gian hàng không hợp lệ.');
        }
        $rawId = trim($rawId);
        if ($rawId === '' || $rawId === '0') {
            $id = 0;
        } else {
            $parsedId = filter_var($rawId, FILTER_VALIDATE_INT);
            if ($parsedId === false || $parsedId < 1) {
                throw new RuntimeException('Mã gian hàng không hợp lệ.');
            }
            $id = (int)$parsedId;
        }
        $isEdit = ($id > 0);

        $rawShopName = $_POST['shop_name'] ?? '';
        $rawAddress = $_POST['address'] ?? '';
        $rawCapacity = $_POST['printer_capacity'] ?? '';
        $rawBankName = $_POST['bank_name'] ?? '';
        $rawBankAccount = $_POST['bank_account'] ?? '';
        $rawBankHolder = $_POST['bank_account_holder'] ?? '';
        $rawStatus = $_POST['status'] ?? '';
        if (
            !is_string($rawShopName)
            || !is_string($rawAddress)
            || !is_string($rawCapacity)
            || !is_string($rawBankName)
            || !is_string($rawBankAccount)
            || !is_string($rawBankHolder)
            || !is_string($rawStatus)
        ) {
            throw new RuntimeException('Dữ liệu gian hàng không hợp lệ.');
        }

        $shopName = trim($rawShopName);
        $address = trim($rawAddress);
        $capacityRaw = trim($rawCapacity);
        $bankNameRaw = trim($rawBankName);
        $bankAccountRaw = trim($rawBankAccount);
        $bankHolderRaw = trim($rawBankHolder);
        $status = trim($rawStatus);

        if (utf8_len($shopName) < 3 || utf8_len($shopName) > 150) {
            throw new RuntimeException('Tên gian hàng phải từ 3 đến 150 ký tự.');
        }
        if (utf8_len($address) < 5 || utf8_len($address) > 255) {
            throw new RuntimeException('Địa chỉ gian hàng phải từ 5 đến 255 ký tự.');
        }
        if ($capacityRaw !== '' && utf8_len($capacityRaw) > 255) {
            throw new RuntimeException('Năng lực máy in tối đa 255 ký tự.');
        }
        if ($bankNameRaw !== '' && utf8_len($bankNameRaw) > 100) {
            throw new RuntimeException('Tên ngân hàng tối đa 100 ký tự.');
        }
        if ($bankAccountRaw !== '' && !preg_match('/\A[0-9]{4,30}\z/', $bankAccountRaw)) {
            throw new RuntimeException('Số tài khoản ngân hàng chỉ gồm 4–30 chữ số.');
        }
        if ($bankHolderRaw !== '' && (utf8_len($bankHolderRaw) < 2 || utf8_len($bankHolderRaw) > 120)) {
            throw new RuntimeException('Tên chủ tài khoản ngân hàng phải từ 2 đến 120 ký tự.');
        }

        $allowedStatuses = array_keys(admin_status_options('vendor'));
        if (!in_array($status, $allowedStatuses, true)) {
            throw new RuntimeException('Trạng thái gian hàng không hợp lệ.');
        }

        $capacity = $capacityRaw === '' ? null : $capacityRaw;
        $bankName = $bankNameRaw === '' ? null : $bankNameRaw;
        $bankAccount = $bankAccountRaw === '' ? null : $bankAccountRaw;
        $bankHolder = $bankHolderRaw === '' ? null : $bankHolderRaw;

        $pdo->beginTransaction();
        try {
            if (!$isEdit) {
                $rawUserId = $_POST['user_id'] ?? 0;
                if (!is_string($rawUserId) && !is_int($rawUserId)) {
                    $pdo->rollBack();
                    throw new RuntimeException('Tài khoản chủ gian hàng không hợp lệ.');
                }
                $userId = positive_int($rawUserId);
                $owner = dbone('SELECT id, role, status FROM users WHERE id = ? FOR UPDATE', [$userId]);
                if (!$owner) {
                    $pdo->rollBack();
                    throw new RuntimeException('Không tìm thấy tài khoản chủ gian hàng.');
                }
                if ((int)$owner['status'] !== 1) {
                    $pdo->rollBack();
                    throw new RuntimeException('Tài khoản chủ gian hàng đang bị khóa.');
                }
                if (!in_array($owner['role'], ['client', 'vendor'], true)) {
                    $pdo->rollBack();
                    throw new RuntimeException('Không thể gán tài khoản Quản trị viên làm chủ gian hàng.');
                }
                $existingShop = dbone('SELECT id FROM vendors WHERE user_id = ?', [$userId]);
                if ($existingShop) {
                    $pdo->rollBack();
                    throw new RuntimeException('Tài khoản này đã sở hữu một gian hàng.');
                }

                execsql(
                    'INSERT INTO vendors(user_id, shop_name, address, printer_capacity, bank_name, bank_account, bank_account_holder, status)
                     VALUES(?,?,?,?,?,?,?,?)',
                    [$userId, $shopName, $address, $capacity, $bankName, $bankAccount, $bankHolder, $status]
                );
                $id = (int)$pdo->lastInsertId();
                $ownerUserId = (int)$owner['id'];
            } else {
                $existing = dbone('SELECT * FROM vendors WHERE id = ? FOR UPDATE', [$id]);
                if (!$existing) {
                    $pdo->rollBack();
                    throw new RuntimeException('Không tìm thấy gian hàng cần cập nhật.');
                }
                $ownerUserId = (int)$existing['user_id'];
                execsql(
                    'UPDATE vendors
                     SET shop_name = ?, address = ?, printer_capacity = ?, bank_name = ?, bank_account = ?, bank_account_holder = ?, status = ?
                     WHERE id = ?',
                    [$shopName, $address, $capacity, $bankName, $bankAccount, $bankHolder, $status, $id]
                );
            }

            if ($status === 'approved') {
                execsql("UPDATE users SET role = 'vendor' WHERE id = ? AND role = 'client'", [$ownerUserId]);
            }
            $pdo->commit();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ((string)$e->getCode() === '23000') {
                throw new RuntimeException('Dữ liệu gian hàng bị trùng hoặc vi phạm ràng buộc.');
            }
            throw $e;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        flash($isEdit ? 'Đã cập nhật thông tin gian hàng.' : 'Đã thêm gian hàng mới.');
        if ($returnDetail && $id > 0) {
            go('admin_vendor_detail', ['id' => $id]);
        }
        go('admin_vendors');
    }

    if ($action === 'admin_vendor_delete') {
        $rawId = $_POST['id'] ?? 0;
        if (!is_string($rawId) && !is_int($rawId)) {
            throw new RuntimeException('Mã gian hàng không hợp lệ.');
        }
        $id = positive_int($rawId);

        $pdo->beginTransaction();
        try {
            $vendor = dbone('SELECT id, user_id, shop_name FROM vendors WHERE id = ? FOR UPDATE', [$id]);
            if (!$vendor) {
                $pdo->rollBack();
                throw new RuntimeException('Không tìm thấy gian hàng cần xóa.');
            }

            $refs = admin_vendor_ref_counts($id);
            if ($refs['total_refs'] > 0) {
                $details = array_filter([
                    $refs['materials'] > 0 ? $refs['materials'] . ' vật liệu' : '',
                    $refs['products_total'] > 0 ? $refs['products_total'] . ' sản phẩm' : '',
                    $refs['custom_quotes'] > 0 ? $refs['custom_quotes'] . ' báo giá' : '',
                    $refs['orders'] > 0 ? $refs['orders'] . ' đơn hàng' : '',
                    $refs['vendor_earnings'] > 0 ? $refs['vendor_earnings'] . ' doanh thu' : '',
                    $refs['vendor_payouts'] > 0 ? $refs['vendor_payouts'] . ' yêu cầu chi trả' : '',
                ]);
                $pdo->rollBack();
                throw new RuntimeException(
                    "Không thể xóa gian hàng \"{$vendor['shop_name']}\" vì vẫn còn " . implode(', ', $details)
                    . '. Hãy chuyển trạng thái sang Từ chối để ngừng hoạt động mà vẫn giữ lịch sử.'
                );
            }

            execsql('DELETE FROM vendors WHERE id = ?', [$id]);
            $otherShop = dbone('SELECT id FROM vendors WHERE user_id = ?', [(int)$vendor['user_id']]);
            if (!$otherShop) {
                execsql("UPDATE users SET role = 'client' WHERE id = ? AND role = 'vendor'", [(int)$vendor['user_id']]);
            }
            $pdo->commit();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ((string)$e->getCode() === '23000') {
                throw new RuntimeException('Không thể xóa gian hàng vì vẫn còn dữ liệu liên kết. Hãy chuyển trạng thái sang Từ chối.');
            }
            throw $e;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        flash("Đã xóa vĩnh viễn gian hàng \"{$vendor['shop_name']}\".");
        go('admin_vendors');
    }

    throw new RuntimeException('Thao tác gian hàng không hợp lệ.');
}
