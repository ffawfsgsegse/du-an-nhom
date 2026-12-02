<?php defined('APP_BOOTSTRAPPED') || exit;
$v = approved_vendor();
$rows = vendor_products((int)$v['id']);
$materials = dball('SELECT * FROM materials WHERE vendor_id=? ORDER BY id DESC', [$v['id']]); ?>
<style>
    .vendor-panel-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
        margin-bottom: 16px;
    }
    .vendor-panel-head h2 {
        margin: 0;
    }
    td.action-cell {
        display: table-cell;
        vertical-align: middle;
        white-space: nowrap;
    }
    .vendor-actions-grid {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        flex-wrap: nowrap;
    }
    .vendor-actions-grid form {
        margin: 0;
        display: inline-flex;
    }
    .v-act-btn {
        height: 30px;
        padding: 0 10px;
        border-radius: 8px;
        font-size: 0.8rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        white-space: nowrap;
        text-decoration: none;
        cursor: pointer;
        transition: all 0.16s ease;
        box-sizing: border-box;
    }
    .v-act-view {
        width: 96px;
        background: rgba(255, 255, 255, 0.04);
        border: 1px solid rgba(255, 255, 255, 0.14);
        color: #cbd5e1;
    }
    .v-act-view:hover {
        background: rgba(255, 255, 255, 0.1);
        color: #ffffff;
    }
    .v-act-edit {
        width: 56px;
        background: rgba(124, 92, 255, 0.14);
        border: 1px solid rgba(124, 92, 255, 0.42);
        color: #c4b5fd;
    }
    .v-act-edit:hover {
        background: rgba(124, 92, 255, 0.28);
        color: #ffffff;
    }
    .v-act-hide {
        width: 52px;
        background: rgba(251, 191, 36, 0.08);
        border: 1px solid rgba(251, 191, 36, 0.28);
        color: #fcd34d;
    }
    .v-act-hide:hover {
        background: rgba(251, 191, 36, 0.2);
        color: #fef08a;
    }
    .v-act-show {
        width: 52px;
        background: rgba(52, 211, 153, 0.12);
        border: 1px solid rgba(52, 211, 153, 0.35);
        color: #6ee7b7;
    }
    .v-act-show:hover {
        background: rgba(52, 211, 153, 0.24);
        color: #ffffff;
    }
    .v-act-del {
        width: 52px;
        margin-left: 4px;
        background: rgba(248, 113, 113, 0.08);
        border: 1px solid rgba(248, 113, 113, 0.28);
        color: #fca5a5;
    }
    .v-act-del:hover {
        background: rgba(248, 113, 113, 0.22);
        border-color: rgba(248, 113, 113, 0.55);
        color: #ffffff;
    }
</style>
<section class="container section page-top">
    <div class="dash-layout"><?php require __DIR__ . '/../partials/side_nav.php'; ?><div class="dash-main">
            <div class="eyebrow">SELLER INVENTORY</div>
            <h1 class="page-title">Sản phẩm <em>của shop</em></h1>
            <p class="muted">Cập nhật số lượng tồn kho có hiệu lực ngay; thay đổi tên, ảnh, giá hoặc phân loại sẽ chuyển sang chờ duyệt.</p>
            <div class="panel">
                <div class="vendor-panel-head">
                    <h2>Danh sách sản phẩm (<?= count($rows) ?>)</h2>
                    <a class="btn btn-primary" href="<?= h(url('vendor_product_edit')) ?>">+ Đăng sản phẩm mới</a>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Ảnh</th>
                                <th>Tên sản phẩm</th>
                                <th>Giá</th>
                                <th>Tồn kho</th>
                                <th>Trạng thái</th>
                                <th>Thao tác</th>
                            </tr>
                        </thead>
                        <tbody><?php foreach ($rows as $p): ?><tr>
                                    <td>
                                        <div class="mini-thumb"><?php if ($p['image_path']): ?><img src="<?= h($p['image_path']) ?>" alt=""><?php else: ?>⬡<?php endif; ?></div>
                                    </td>
                                    <td>
                                        <b><?= h($p['name']) ?></b>
                                        <?php if ($p['status'] === 'rejected' && !empty($p['reject_reason'])): ?>
                                            <div style="margin-top:4px;font-size:0.85rem;color:#ff7b72">
                                                ✕ Lý do từ chối: <?= h($p['reject_reason']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= money($p['price']) ?></td>
                                    <td><?= $p['stock'] ?></td>
                                    <td>
                                        <?php if ($p['status'] === 'rejected'): ?>
                                            <span class="status-pill" style="background:rgba(255,107,107,.16);color:#ff7b72;border-color:rgba(255,107,107,.35)">Đã từ chối</span>
                                        <?php else: ?>
                                            <span class="status-pill"><?= h($p['status']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="action-cell">
                                        <div class="vendor-actions-grid">
                                            <a class="v-act-btn v-act-view" href="<?= h(url('product', ['id' => $p['id']])) ?>"><?= $p['status'] === 'active' ? 'Xem' : 'Xem trước' ?></a>
                                            <a class="v-act-btn v-act-edit" href="<?= h(url('vendor_product_edit', ['id' => $p['id']])) ?>">Sửa</a>
                                            <?php if ($p['status'] !== 'hidden'): ?>
                                                <form method="post" action="<?= h(url('vendor_products')) ?>"><?php csrf_field(); ?><input type="hidden" name="action" value="vendor_product_hide"><input type="hidden" name="id" value="<?= $p['id'] ?>"><button class="v-act-btn v-act-hide">Ẩn</button></form>
                                            <?php else: ?>
                                                <form method="post" action="<?= h(url('vendor_products')) ?>"><?php csrf_field(); ?><input type="hidden" name="action" value="vendor_product_show"><input type="hidden" name="id" value="<?= $p['id'] ?>"><button class="v-act-btn v-act-show">Hiện</button></form>
                                            <?php endif; ?>
                                            <form method="post" action="<?= h(url('vendor_products')) ?>" data-confirm="Xóa mềm sản phẩm này? Không xóa lịch sử đơn hàng."><?php csrf_field(); ?><input type="hidden" name="action" value="vendor_product_delete"><input type="hidden" name="id" value="<?= $p['id'] ?>"><button class="v-act-btn v-act-del">Xóa</button></form>
                                        </div>
                                    </td>
                                </tr><?php endforeach; ?></tbody>
                    </table>
                </div><?php if (!$rows): ?><p class="muted">Chưa có sản phẩm. Bấm Đăng sản phẩm mới để bắt đầu.</p><?php endif; ?>
            </div>
            <div class="panel">
                <h2>Vật liệu của shop</h2>
                <p class="muted">Bạn cần tạo ít nhất một vật liệu trước khi đăng sản phẩm.</p>
                <div class="materials-tags"><?php foreach ($materials as $m): ?><span class="pill"><?= h($m['name']) ?> (<?= money($m['price_per_cm3']) ?> / cm³)</span><?php endforeach; ?></div>
                <form method="post" action="<?= h(url('vendor_products')) ?>" class="market-form-inline"><?php csrf_field(); ?><input type="hidden" name="action" value="vendor_material_add"><label>Tên vật liệu<input name="name" required placeholder="PLA+, ABS, Resin..."></label><label>Đơn giá / cm³<input type="number" name="price_per_cm3" min="1000" step="1000" required placeholder="3000"></label><button class="btn btn-primary">+ Thêm vật liệu</button></form>
            </div>
        </div>
    </div>
</section>