<?php
use App\Models\Employee;
use App\Services\CafeReceiptDraft;

$actor = (int) session()->get('person_id');
if ($actor > 0 && model(Employee::class)->has_grant('reports_sales', $actor)
    && preg_match('/^[0-9a-f]{64}$/iD', (string) env('CAFE_RECEIPT_SIGNING_KEY', ''))):
    helper(['form', 'url']);
    $receiptRef = CafeReceiptDraft::capture(
        (int) ($sale_id_num ?? 0),
        $actor,
        (array) ($cart ?? []),
        $total ?? null,
        (string) ($transaction_time ?? ''),
        (array) ($config ?? []),
    );
    ?>
    <div class="print_hide" style="margin:16px auto;text-align:center">
        <?php if ($receiptRef): ?>
            <form method="post" action="<?= esc(site_url('cafe-receipts/issue/' . (int) $sale_id_num), 'attr') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="receipt_ref" value="<?= esc($receiptRef, 'attr') ?>">
                <button type="submit" class="btn btn-success btn-sm">Phát hành phiếu có QR</button>
            </form>
        <?php endif; ?>
        <a class="btn btn-link" href="<?= esc(site_url('cafe-receipts'), 'attr') ?>">Danh sách phiếu</a>
    </div>
<?php endif; ?>
