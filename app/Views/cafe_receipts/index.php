<?php
$title = 'Quản lý phiếu thanh toán';
require __DIR__ . '/_top.php';
?>
<div class="head">
    <h1><?= esc($title) ?></h1>
    <form class="tools" method="get" action="<?= esc(site_url('cafe-receipts'), 'attr') ?>">
        <input type="search" name="q" maxlength="20" placeholder="Mã phiếu hoặc giao dịch"
               aria-label="Tìm mã phiếu hoặc giao dịch" value="<?= esc($query, 'attr') ?>">
        <button class="btn" type="submit">Tìm</button>
        <?php if ($query !== ''): ?>
            <a class="link" href="<?= esc(site_url('cafe-receipts'), 'attr') ?>">Xóa bộ lọc</a>
        <?php endif; ?>
    </form>
</div>
<section class="card">
    <table class="ledger">
        <thead>
        <tr>
            <th>Mã phiếu</th><th>Giao dịch</th><th>Phát hành</th>
            <th class="right">Tổng tiền</th><th>Trạng thái</th><th class="right">Thao tác</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($receipts as $entry): ?>
            <tr>
                <td><?= esc($entry['code']) ?></td>
                <td><?= $entry['valid'] ? 'POS ' . (int) $entry['snapshot']['sale_id'] : '—' ?></td>
                <td><?= esc($entry['time']) ?></td>
                <td class="right"><?= $entry['valid'] ? $money($entry['snapshot']['total']) : '—' ?></td>
                <td><span class="pill <?= $entry['valid'] ? '' : 'bad' ?>"><?= $entry['valid'] ? 'Đã phát hành' : 'Không hợp lệ' ?></span></td>
                <td class="right">
                    <?php if ($entry['valid']): ?>
                        <a class="link" href="<?= esc(site_url('cafe-receipts/view/' . $entry['row']['public_token']), 'attr') ?>">Xem phiếu →</a>
                    <?php else: ?>
                        #<?= (int) $entry['row']['receipt_id'] ?>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (! $receipts): ?>
            <tr><td colspan="6" class="empty"><?= $query !== '' ? 'Không tìm thấy phiếu.' : 'Mở một giao dịch đã hoàn tất để phát hành phiếu đầu tiên.' ?></td></tr>
        <?php endif; ?>
        </tbody>
    </table>
    <div class="pager"><?= count($receipts) ?> <?= $query !== '' ? 'kết quả' : 'phiếu gần nhất' ?></div>
</section>
</main>
</body>
</html>
