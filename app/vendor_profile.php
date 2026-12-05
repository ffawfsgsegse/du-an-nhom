<?php
declare(strict_types=1);
defined('APP_BOOTSTRAPPED') || exit;
require_once __DIR__ . '/withdrawal_banks.php';

const VENDOR_PRINT_TECHNOLOGIES = ['FDM', 'SLA/DLP Resin', 'SLS', 'MJF'];

function vendor_profile_values(?array $vendor = null): array
{
    $fields = [
        'shop_name' => [3, 150, 'Tên gian hàng'],
        'address' => [5, 255, 'Địa chỉ xưởng'],
        'contact_phone' => [$vendor ? 0 : 8, 20, 'Điện thoại liên hệ'],
        'printer_capacity' => [1, 255, 'Danh sách máy in'],
        'max_build_volume' => [0, 100, 'Khổ in tối đa'],
        'description' => [0, 1000, 'Giới thiệu năng lực in'],
        'tax_or_cccd' => [9, 30, 'CCCD hoặc mã số thuế'],
        'bank_name' => [1, 100, 'Ngân hàng'],
        'bank_account' => [6, 30, 'Số tài khoản'],
        'bank_account_holder' => [3, 120, 'Tên chủ tài khoản'],
    ];
    $values = [];
    foreach ($fields as $name => [$min, $max, $label]) {
        $inputName = $name === 'printer_capacity' && !$vendor ? 'capacity' : $name;
        $raw = $_POST[$inputName] ?? '';
        if ($name === 'tax_or_cccd' && !empty($vendor['tax_or_cccd'])) {
            $raw = $vendor['tax_or_cccd'];
        }
        $value = is_string($raw) ? trim($raw) : '';
        $length = preg_match_all('/./us', $value);
        if ($length === false || $length < $min || $length > $max) {
            throw new RuntimeException($label . ' cần từ ' . $min . ' đến ' . $max . ' ký tự.');
        }
        $values[$name] = $value === '' ? null : $value;
    }
    if ($values['contact_phone'] !== null && !preg_match('/^[+0-9 .-]{8,20}$/D', $values['contact_phone'])) {
        throw new RuntimeException('Số điện thoại liên hệ không hợp lệ.');
    }
    if (!preg_match('/^[0-9]{6,30}$/D', $values['bank_account'])) {
        throw new RuntimeException('Số tài khoản cần từ 6 đến 30 chữ số.');
    }
    $tech = $_POST['printer_tech'] ?? [];
    $selected = is_array($tech)
        ? array_filter(VENDOR_PRINT_TECHNOLOGIES, static fn(string $option): bool => in_array($option, $tech, true))
        : [];
    if (!$selected) {
        throw new RuntimeException('Hãy chọn ít nhất một công nghệ in.');
    }
    $values['printer_tech'] = implode(', ', $selected);
    $values['bank_name'] = withdrawal_bank_name($values['bank_name']);
    return $values;
}
