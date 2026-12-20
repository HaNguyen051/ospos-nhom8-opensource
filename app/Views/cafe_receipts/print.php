<?php
$title = 'In ' . $code;
require __DIR__ . '/_top.php';
?>
<div class="printTools">
    <a class="btn" href="<?= esc(site_url('cafe-receipts/view/' . $row['public_token']), 'attr') ?>">← Chi tiết</a>
    <button type="button" class="btn primary" id="cafe-print">In phiếu</button>
</div>
<article class="paper">
    <div class="center">
        <?php if ($cafeLogoUrl !== ''): ?>
            <img class="print-logo" src="<?= esc($cafeLogoUrl, 'attr') ?>" alt="">
        <?php endif; ?>
        <h1><?= esc($snapshot['company']) ?></h1>
        <h2>PHIẾU THANH TOÁN</h2>
        <b><?= esc($code) ?> · POS <?= (int) $snapshot['sale_id'] ?></b>
    </div>
    <div class="row"><span>Phát hành</span><strong><?= esc($time) ?></strong></div>
    <?php require __DIR__ . '/_items.php'; ?>
    <div class="qr" data-qr="<?= esc($verifyUrl, 'attr') ?>"></div>
    <p class="center">Quét mã để xác thực phiếu</p>
    <p class="center foot">Cảm ơn quý khách và hẹn gặp lại!</p>
</article>
</main>
<script src="<?= esc(base_url('js/cafe-receipt-qr.js'), 'attr') ?>"></script>
</body>
</html>
