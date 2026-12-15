<?php
$title = $code;
$token = $row['public_token'];
require __DIR__ . '/_top.php';
?>
<div class="head">
    <div><h1><?= esc($code) ?></h1><p class="muted">POS <?= (int) $snapshot['sale_id'] ?> · <?= esc($snapshot['company']) ?></p></div>
    <span class="pill">Đã xác thực</span>
</div>
<div class="split">
    <section class="card pad">
        <h2>Chi tiết phiếu</h2>
        <div class="row"><span>Thời gian bán</span><strong><?= esc($snapshot['sale_time']) ?></strong></div>
        <div class="row"><span>Phát hành</span><strong><?= esc($time) ?></strong></div>
        <?php require __DIR__ . '/_items.php'; ?>
        <div class="actions">
            <a class="btn" href="<?= esc(site_url('cafe-receipts/print/' . $token), 'attr') ?>">Xem bản in</a>
            <form method="post" action="<?= esc(site_url('cafe-receipts/reprint/' . $token), 'attr') ?>">
                <?= csrf_field() ?>
                <button class="btn primary" type="submit">Yêu cầu in lại</button>
            </form>
        </div>
    </section>
    <aside class="stack">
        <div class="card pad center">
            <h2>QR xác thực</h2>
            <div class="qr" data-qr="<?= esc($verifyUrl, 'attr') ?>"></div>
            <a class="link" href="<?= esc($verifyUrl, 'attr') ?>" target="_blank" rel="noopener noreferrer">Xác thực phiếu ↗</a>
        </div>
        <section class="card pad">
            <h2>Lịch sử thao tác</h2>
            <ul class="events">
                <?php foreach ($events as $event): ?>
                    <li>
                        <strong><?= $event['event_type'] === 'ISSUED' ? 'Phát hành phiếu' : 'Yêu cầu in lại' ?></strong>
                        <small>Nhân viên #<?= (int) $event['employee_id'] ?> · <?= esc(date('d/m/Y H:i', strtotime($event['created_at'] . ' UTC'))) ?></small>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    </aside>
</div>
</main>
<script src="<?= esc(base_url('js/cafe-receipt-qr.js'), 'attr') ?>"></script>
</body>
</html>
