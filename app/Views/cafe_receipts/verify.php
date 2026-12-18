<?php
$title = 'Xác thực phiếu';
$guest = true;
require __DIR__ . '/_top.php';
?>
<section class="card verify" data-cafe-verify="1">
    <div class="seal <?= $valid ? '' : 'bad' ?>"><?= $valid ? '✓' : '!' ?></div>
    <?php if ($valid): ?>
        <h1>Phiếu hợp lệ</h1>
        <div class="row"><span>Mã phiếu</span><strong><?= esc($code) ?></strong></div>
        <div class="row"><span>Phát hành</span><strong><?= esc($time) ?></strong></div>
        <div class="row"><span>Tổng thanh toán</span><strong class="amount"><?= $money($total) ?></strong></div>
    <?php else: ?>
        <h1><?= esc($message) ?></h1>
        <p>Vui lòng liên hệ quầy thu ngân để đối chiếu.</p>
    <?php endif; ?>
</section>
</main>
</body>
</html>
