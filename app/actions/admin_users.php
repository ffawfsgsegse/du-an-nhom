<?php
declare(strict_types=1);
defined('APP_BOOTSTRAPPED') || exit;

function admin_user_action(string $action): void
{
    global $pdo;
    $admin = need_role('admin');
    $adminId = (int)$admin['id'];
    $returnTo = is_string($_POST['return_to'] ?? null) ? $_POST['return_to'] : '';
    $returnDetail = ($returnTo === 'detail');

    if ($action === 'admin_user_toggle') {
        $rawId = $_POST['id'] ?? 0;
        if (!is_string($rawId) && !is_int($rawId)) {
            throw new RuntimeException('Mã người dùng không hợp lệ.');
        }
        $id = positive_int($rawId);

        $pdo->beginTransaction();
        try {
            $target = dbone('SELECT id, role, status FROM users WHERE id = ? FOR UPDATE', [$id]);
            if (!$target) {
                $pdo->rollBack();
                throw new RuntimeException('Không tìm thấy tài khoản.');
            }
            if ($target['role'] === 'admin' || $id === $adminId) {
                $pdo->rollBack();
                throw new RuntimeException('Không thể khóa hoặc thay đổi tài khoản quản trị.');
            }
            $nextStatus = (int)$target['status'] ? 0 : 1;
            execsql('UPDATE users SET status = ? WHERE id = ?', [$nextStatus, $id]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        flash($nextStatus === 1 ? 'Đã mở khóa tài khoản.' : 'Đã khóa tài khoản.');
        if ($returnDetail) {
            go('admin_user_detail', ['id' => $id]);
        }
        go('admin_users');
    }

    if ($action === 'admin_user_save') {
        $rawId = $_POST['id'] ?? '';
        if (is_int($rawId)) {
            $rawId = (string)$rawId;
        }
        if (!is_string($rawId)) {
            throw new RuntimeException('Mã người dùng không hợp lệ.');
        }
        $rawId = trim($rawId);
        if ($rawId === '' || $rawId === '0') {
            $id = 0;
        } else {
            $parsedId = filter_var($rawId, FILTER_VALIDATE_INT);
            if ($parsedId === false || $parsedId < 1) {
                throw new RuntimeException('Mã người dùng không hợp lệ.');
            }
            $id = (int)$parsedId;
        }
        $isEdit = ($id > 0);

        $rawName = $_POST['full_name'] ?? '';
        $rawEmail = $_POST['email'] ?? '';
        $rawPhone = $_POST['phone'] ?? '';
        $rawRole = $_POST['role'] ?? '';
        $rawPassword = $_POST['password'] ?? '';
        if (
            !is_string($rawName)
            || !is_string($rawEmail)
            || !is_string($rawPhone)
            || !is_string($rawRole)
            || !is_string($rawPassword)
        ) {
            throw new RuntimeException('Dữ liệu tài khoản không hợp lệ.');
        }

        $fullName = trim($rawName);
        $email = strtolower(trim($rawEmail));
        $phoneRaw = trim($rawPhone);
        $role = trim($rawRole);
        $password = $rawPassword;

        if (utf8_len($fullName) < 2 || utf8_len($fullName) > 100) {
            throw new RuntimeException('Họ tên phải từ 2 đến 100 ký tự.');
        }
        if ($email === '' || strlen($email) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Email không hợp lệ hoặc vượt quá 120 ký tự.');
        }
        if ($phoneRaw !== '' && !preg_match('/^[+0-9 .-]{8,20}$/D', $phoneRaw)) {
            throw new RuntimeException('Số điện thoại phải từ 8 đến 20 ký tự gồm số, khoảng trắng, dấu + . -.');
        }
        $phone = $phoneRaw === '' ? null : $phoneRaw;

        if (!in_array($role, ['client', 'vendor'], true)) {
            throw new RuntimeException('Vai trò chỉ chấp nhận Khách hàng hoặc Người bán.');
        }

        if (array_key_exists('status', $_POST)) {
            $rawStatus = $_POST['status'];
            if (is_int($rawStatus)) {
                $rawStatus = (string)$rawStatus;
            }
            if (!is_string($rawStatus)) {
                throw new RuntimeException('Trạng thái tài khoản không hợp lệ.');
            }
            $rawStatus = trim($rawStatus);
            if (!in_array($rawStatus, ['0', '1'], true)) {
                throw new RuntimeException('Trạng thái tài khoản không hợp lệ.');
            }
            $status = (int)$rawStatus;
        } else {
            $status = 1;
        }

        if (!$isEdit) {
            if (utf8_len($password) < 8 || strlen($password) > 255) {
                throw new RuntimeException('Mật khẩu phải từ 8 đến 255 ký tự.');
            }
        } elseif ($password !== '' && (utf8_len($password) < 8 || strlen($password) > 255)) {
            throw new RuntimeException('Mật khẩu mới phải từ 8 đến 255 ký tự.');
        }

        $pdo->beginTransaction();
        try {
            if ($isEdit) {
                $existing = dbone('SELECT id, role, status FROM users WHERE id = ? FOR UPDATE', [$id]);
                if (!$existing) {
                    $pdo->rollBack();
                    throw new RuntimeException('Không tìm thấy tài khoản cần cập nhật.');
                }
                if ($existing['role'] === 'admin' || $id === $adminId) {
                    $pdo->rollBack();
                    throw new RuntimeException('Không thể chỉnh sửa hoặc hạ quyền tài khoản quản trị.');
                }
                if (!array_key_exists('status', $_POST)) {
                    $status = (int)$existing['status'];
                }
            }

            $dup = dbone('SELECT id FROM users WHERE email = ? AND id <> ?', [$email, $id]);
            if ($dup) {
                $pdo->rollBack();
                throw new RuntimeException("Email \"$email\" đã tồn tại trong hệ thống.");
            }

            if ($isEdit) {
                if ($password !== '') {
                    execsql(
                        'UPDATE users SET full_name = ?, email = ?, phone = ?, role = ?, status = ?, password = ? WHERE id = ?',
                        [$fullName, $email, $phone, $role, $status, password_hash($password, PASSWORD_DEFAULT), $id]
                    );
                } else {
                    execsql(
                        'UPDATE users SET full_name = ?, email = ?, phone = ?, role = ?, status = ? WHERE id = ?',
                        [$fullName, $email, $phone, $role, $status, $id]
                    );
                }
            } else {
                execsql(
                    'INSERT INTO users(full_name, email, phone, password, role, status, email_verified_at) VALUES(?,?,?,?,?,?,NOW())',
                    [$fullName, $email, $phone, password_hash($password, PASSWORD_DEFAULT), $role, $status]
                );
                $id = (int)$pdo->lastInsertId();
            }
            $pdo->commit();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ((string)$e->getCode() === '23000') {
                throw new RuntimeException("Email \"$email\" đã tồn tại trong hệ thống.");
            }
            throw $e;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        flash($isEdit ? 'Đã cập nhật thông tin người dùng.' : 'Đã thêm người dùng mới.');
        if ($returnDetail && $id > 0) {
            go('admin_user_detail', ['id' => $id]);
        }
        go('admin_users');
    }

    if ($action === 'admin_user_delete') {
        $rawId = $_POST['id'] ?? 0;
        if (!is_string($rawId) && !is_int($rawId)) {
            throw new RuntimeException('Mã người dùng không hợp lệ.');
        }
        $id = positive_int($rawId);

        $pdo->beginTransaction();
        try {
            $target = dbone('SELECT id, full_name, role FROM users WHERE id = ? FOR UPDATE', [$id]);
            if (!$target) {
                $pdo->rollBack();
                throw new RuntimeException('Không tìm thấy tài khoản cần xóa.');
            }
            if ($target['role'] === 'admin' || $id === $adminId) {
                $pdo->rollBack();
                throw new RuntimeException('Không thể xóa tài khoản quản trị hoặc tài khoản đang đăng nhập.');
            }

            $refs = admin_user_reference_counts($id);
            if ($refs['total'] > 0) {
                $pdo->rollBack();
                throw new RuntimeException(
                    "Không thể xóa tài khoản \"{$target['full_name']}\" vì còn {$refs['total']} dữ liệu liên kết (gian hàng, đơn hàng, báo giá, đánh giá, ví hoặc lịch sử xử lý). Hãy dùng chức năng Khóa tài khoản."
                );
            }

            execsql('DELETE FROM users WHERE id = ?', [$id]);
            $pdo->commit();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ((string)$e->getCode() === '23000') {
                throw new RuntimeException('Không thể xóa tài khoản vì vẫn còn dữ liệu liên kết. Hãy dùng chức năng Khóa tài khoản.');
            }
            throw $e;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        flash("Đã xóa vĩnh viễn tài khoản \"{$target['full_name']}\".");
        go('admin_users');
    }

    throw new RuntimeException('Thao tác người dùng không hợp lệ.');
}
