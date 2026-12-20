<?php
/**
 * @var string $title
 * @var string $subtitle
 * @var array $daily_data
 * @var array $sales_summary
 * @var array $best_selling_items
 */
?>

<?= view('partial/header') ?>

<div id="page_title"><?= esc($title) ?></div>
<div id="page_subtitle"><?= esc($subtitle) ?></div>

<h4><?= lang('Reports.sales_summary_report') ?></h4>
<div class="table-responsive">
    <table class="table table-striped table-bordered">
        <thead>
            <tr>
                <th><?= lang('Reports.date') ?></th>
                <th><?= lang('Reports.sales') ?></th>
                <th><?= lang('Reports.quantity') ?></th>
                <th><?= lang('Reports.subtotal') ?></th>
                <th><?= lang('Reports.tax') ?></th>
                <th><?= lang('Reports.total') ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($daily_data as $row) { ?>
                <tr>
                    <td><?= esc($row['sale_date']) ?></td>
                    <td><?= esc($row['sales']) ?></td>
                    <td><?= esc($row['quantity']) ?></td>
                    <td><?= esc($row['subtotal']) ?></td>
                    <td><?= esc($row['tax']) ?></td>
                    <td><?= esc($row['total']) ?></td>
                </tr>
            <?php } ?>
        </tbody>
        <?php if ($sales_summary !== []) { ?>
            <tfoot>
                <tr>
                    <th colspan="5"><?= lang('Reports.total') ?></th>
                    <th><?= esc(to_currency($sales_summary['total'] ?? 0)) ?></th>
                </tr>
            </tfoot>
        <?php } ?>
    </table>
</div>

<h4><?= lang('Reports.items_summary_report') ?></h4>
<div class="table-responsive">
    <table class="table table-striped table-bordered">
        <thead>
            <tr>
                <th><?= lang('Reports.item') ?></th>
                <th><?= lang('Reports.category') ?></th>
                <th><?= lang('Reports.quantity') ?></th>
                <th><?= lang('Reports.total') ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($best_selling_items as $row) { ?>
                <tr>
                    <td><?= esc($row['item_name']) ?></td>
                    <td><?= esc($row['category']) ?></td>
                    <td><?= esc($row['quantity']) ?></td>
                    <td><?= esc($row['total']) ?></td>
                </tr>
            <?php } ?>
        </tbody>
    </table>
</div>

<?= view('partial/footer') ?>
