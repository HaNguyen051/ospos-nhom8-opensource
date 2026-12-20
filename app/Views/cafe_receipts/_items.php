<table class="items">
    <thead><tr><th>Món</th><th class="right">SL</th><th class="right">Đơn giá</th></tr></thead>
    <tbody>
    <?php foreach ($snapshot['items'] as $item): ?>
        <tr>
            <td>
                <?= esc($item['name']) ?>
                <?php if ($item['description'] !== ''): ?><small><?= esc($item['description']) ?></small><?php endif; ?>
            </td>
            <td class="right"><?= esc($qty($item['quantity'])) ?></td>
            <td class="right money"><?= $money($item['unit_price']) ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<div class="row"><b>Tổng thanh toán</b><strong class="amount"><?= $money($snapshot['total']) ?></strong></div>
