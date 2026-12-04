<?php
/**
 * @var string $currentTableName
 * @var array $availableTables
 * @var array $suspendedOrders
 * @var bool $canUseSuspended
 */

$availableTables = array_map('esc', $availableTables);
$suspendedOrders = array_map('esc', $suspendedOrders);
$sourceOptions = ['' => esc(lang('Sales.table_current_cart', ['table' => $currentTableName]))] + $suspendedOrders;
?>

<div id="table_actions">
    <fieldset>
        <legend><?= lang('Sales.move_table') ?></legend>

        <?php if (empty($availableTables)) { ?>
            <p class="text-muted"><?= lang('Sales.move_table_none') ?></p>
        <?php } else { ?>
            <?= form_open('sales/moveTable', ['id' => 'move_table_form', 'class' => 'form-horizontal']) ?>
                <div class="form-group form-group-sm">
                    <?= form_label(lang('Sales.move_table_source'), 'move_source_sale_id', ['class' => 'control-label col-xs-4']) ?>
                    <div class="col-xs-8">
                        <?= form_dropdown('source_sale_id', $sourceOptions, '', ['id' => 'move_source_sale_id', 'class' => 'form-control input-sm']) ?>
                    </div>
                </div>
                <div class="form-group form-group-sm">
                    <?= form_label(lang('Sales.move_table_target'), 'move_target_table_id', ['class' => 'control-label col-xs-4']) ?>
                    <div class="col-xs-8">
                        <?= form_dropdown('target_table_id', $availableTables, '', ['id' => 'move_target_table_id', 'class' => 'form-control input-sm']) ?>
                    </div>
                </div>
                <div class="text-right">
                    <button type="submit" id="move_table_submit" class="btn btn-primary btn-sm">
                        <span class="glyphicon glyphicon-transfer">&nbsp;</span><?= lang('Sales.move_table') ?>
                    </button>
                </div>
            <?= form_close() ?>
        <?php } ?>
    </fieldset>

    <fieldset style="margin-top: 15px;">
        <legend><?= lang('Sales.merge_table') ?></legend>

        <?php if (!$canUseSuspended) { ?>
            <p class="text-muted"><?= lang('Sales.not_authorized') ?></p>
        <?php } elseif (empty($suspendedOrders)) { ?>
            <p class="text-muted"><?= lang('Sales.merge_table_none') ?></p>
        <?php } else { ?>
            <?= form_open('sales/mergeTable', ['id' => 'merge_table_form', 'class' => 'form-horizontal']) ?>
                <p class="help-block"><?= esc(lang('Sales.merge_table_help', ['table' => $currentTableName])) ?></p>
                <div class="form-group form-group-sm">
                    <?= form_label(lang('Sales.merge_table_source'), 'merge_source_sale_id', ['class' => 'control-label col-xs-4']) ?>
                    <div class="col-xs-8">
                        <?= form_dropdown('source_sale_id', $suspendedOrders, '', ['id' => 'merge_source_sale_id', 'class' => 'form-control input-sm']) ?>
                    </div>
                </div>
                <div class="text-right">
                    <button type="submit" id="merge_table_submit" class="btn btn-warning btn-sm">
                        <span class="glyphicon glyphicon-resize-small">&nbsp;</span><?= lang('Sales.merge_table') ?>
                    </button>
                </div>
            <?= form_close() ?>
        <?php } ?>
    </fieldset>
</div>
