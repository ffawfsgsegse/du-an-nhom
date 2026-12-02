<?php
declare(strict_types=1);
defined('APP_BOOTSTRAPPED') || exit;

function cart_action(string $action): void
{
    if ($action === 'cart_clear') {
        unset($_SESSION['cart'], $_SESSION['checkout_quote']);
        flash('Đã xóa giỏ hàng.');
        go('cart');
    }

    if ($action === 'cart_update') {
        $key = $_POST['cart_key'] ?? ($_POST['product_id'] ?? '');
        if ((!is_int($key) && !is_string($key)) || !array_key_exists($key, $_SESSION['cart'] ?? [])) {
            throw new RuntimeException('Mục này không còn trong giỏ hàng.');
        }
        if (filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT) === 0) {
            unset($_SESSION['cart'][$key], $_SESSION['checkout_quote']);
            flash('Đã bỏ sản phẩm khỏi giỏ.');
            go('cart');
        }
    } elseif ($action === 'cart_add') {
        $id = positive_int($_POST['product_id'] ?? 0, 2147483647);
        $requested = $_POST['variant_id'] ?? '0';
        $variant = in_array($requested, [0, '0'], true) ? 0 : positive_int($requested, 2147483647);
        $key = $variant ? $id . '_' . $variant : $id;
    } else {
        throw new RuntimeException('Thao tác giỏ hàng không hợp lệ.');
    }

    $ids = product_cart_ids($key);
    $product = $ids ? public_product($ids[0]) : null;
    if (!$product) {
        throw new RuntimeException('Sản phẩm không còn bán.');
    }
    [$productId, $variantId] = $ids;
    $variants = active_product_variants($productId);
    $variant = null;
    if ($variants) {
        foreach ($variants as $option) {
            if (($variantId && (int)$option['id'] === $variantId)
                || (!$variantId && $action === 'cart_add' && (int)$option['stock'] > 0)) {
                $variant = $option;
                break;
            }
        }
        if (!$variant) {
            throw new RuntimeException('Hãy chọn lại phân loại còn hàng của sản phẩm.');
        }
        $key = $productId . '_' . $variant['id'];
    } elseif ($variantId) {
        throw new RuntimeException('Phân loại này đã ngừng bán.');
    }

    $qty = positive_int($_POST['quantity'] ?? 1, 100);
    if ($action === 'cart_add') {
        $qty += (int)($_SESSION['cart'][$key] ?? 0);
    }
    $stock = min((int)$product['stock'], (int)($variant['stock'] ?? $product['stock']));
    if ($qty > min(100, $stock)) {
        throw new RuntimeException('Số lượng vượt tồn kho hoặc giới hạn 100 sản phẩm mỗi mục.');
    }
    $_SESSION['cart'][$key] = $qty;
    unset($_SESSION['checkout_quote']);
    flash($action === 'cart_add' ? 'Đã thêm vào giỏ hàng.' : 'Đã cập nhật giỏ hàng.');
    go('cart');
}
