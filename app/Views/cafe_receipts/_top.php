<?php
$cafeLogo    = basename((string) ($config['company_logo'] ?? ''));
$cafeLogoUrl = $cafeLogo === '' ? '' : base_url('uploads/' . rawurlencode($cafeLogo));
$cafeName    = trim((string) ($config['company'] ?? '')) ?: 'Cafe POS';
$money       = static fn ($value) => number_format((float) $value, 0, ',', '.') . ' ₫';
$qty         = static function ($value): string {
    $number = (string) $value;

    return str_replace('.', ',', str_contains($number, '.') ? rtrim(rtrim($number, '0'), '.') : $number);
};
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <meta name="robots" content="noindex,nofollow">
    <title><?= esc($title) ?> · Cafe POS</title>
    <link rel="stylesheet" href="<?= esc(base_url('css/cafe-smart-receipts.css'), 'attr') ?>">
</head>
<body>
<header class="top">
    <div class="bar">
        <div class="brand">
            <?php if ($cafeLogoUrl !== ''): ?>
                <img class="cafe-mark" src="<?= esc($cafeLogoUrl, 'attr') ?>" alt="">
            <?php else: ?>
                <i><svg width="26" height="26" viewBox="0 0 28 28" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 11h15v4a7 7 0 0 1-7 7h-1a7 7 0 0 1-7-7zM19 12h2a3 3 0 0 1 0 6h-2M3 25h19M9 8c2-2-2-3 0-5M14 8c2-2-2-3 0-5"/></svg></i>
            <?php endif; ?>
            <?= esc($cafeName) ?>
        </div>
        <?php if (empty($guest)): ?>
            <nav>
                <a href="<?= esc(site_url('cafe-receipts'), 'attr') ?>">Danh sách phiếu</a>
                <a href="<?= esc(site_url('sales/manage'), 'attr') ?>">Giao dịch</a>
                <a href="<?= esc(site_url('sales'), 'attr') ?>">Bán hàng</a>
            </nav>
        <?php endif; ?>
    </div>
</header>
<main>
