<?php
/**
 * @var string $controller_name
 * @var string $selected_zone
 * @var array  $zones
 * @var array  $tables
 * @var array  $stats
 */
?>

<?= view('partial/header') ?>

<link rel="stylesheet" href="css/tables.css">

<div class="tables-header-bar">
    <div class="tables-title-section">
        <h2 class="tables-title">
            <span class="glyphicon glyphicon-th"></span>
            <?= lang('Tables.tables') ?>
        </h2>

        <div class="tables-stats-bar">
            <div class="stat-pill stat-total">
                <span class="glyphicon glyphicon-th-large"></span>
                <span><?= lang('Tables.total_tables') ?>:</span>
                <strong id="stat_total"><?= esc($stats['total']) ?></strong>
            </div>
            <div class="stat-pill stat-empty">
                <span class="stat-dot"></span>
                <span><?= lang('Tables.empty_tables') ?>:</span>
                <strong id="stat_empty"><?= esc($stats['empty']) ?></strong>
            </div>
            <div class="stat-pill stat-occupied">
                <span class="stat-dot pulse"></span>
                <span><?= lang('Tables.occupied_tables') ?>:</span>
                <strong id="stat_occupied"><?= esc($stats['occupied']) ?></strong>
            </div>
            <div class="stat-pill">
                <span class="glyphicon glyphicon-dashboard"></span>
                <span><?= lang('Tables.occupancy_rate') ?>:</span>
                <strong id="stat_rate"><?= esc($stats['occupancy_rate']) ?>%</strong>
            </div>
        </div>
    </div>

    <div class="tables-toolbar">
        <div class="zone-nav-tabs">
            <a href="<?= site_url('tables?zone=all') ?>" class="zone-tab <?= $selected_zone === 'all' ? 'active' : '' ?>">
                <?= lang('Tables.all_zones') ?>
            </a>
            <?php foreach ($zones as $zone): ?>
                <a href="<?= site_url('tables?zone=' . urlencode($zone)) ?>" class="zone-tab <?= $selected_zone === $zone ? 'active' : '' ?>">
                    <?= esc($zone) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="action-buttons-group">
            <button type="button" id="btn_toggle_arrange" class="btn btn-default btn-sm">
                <span class="glyphicon glyphicon-move"></span>
                <span id="arrange_btn_text"><?= lang('Tables.arrange_mode') ?></span>
            </button>
            <button type="button" id="btn_save_positions" class="btn btn-success btn-sm" style="display: none;">
                <span class="glyphicon glyphicon-floppy-disk"></span>
                <?= lang('Tables.save_layout') ?>
            </button>
            <button type="button" id="btn_auto_arrange" class="btn btn-default btn-sm" style="display: none;">
                <span class="glyphicon glyphicon-th"></span>
                <?= lang('Tables.reset_layout') ?>
            </button>
            <button type="button" id="btn_add_table" class="btn btn-primary btn-sm">
                <span class="glyphicon glyphicon-plus"></span>
                <?= lang('Tables.add_table') ?>
            </button>
            <button type="button" id="btn_refresh" class="btn btn-default btn-sm" title="<?= lang('Tables.refresh') ?>">
                <span class="glyphicon glyphicon-refresh"></span>
            </button>
            <a href="<?= site_url('sales') ?>" class="btn btn-info btn-sm">
                <span class="glyphicon glyphicon-shopping-cart"></span>
                <?= lang('Tables.open_sales') ?>
            </a>
        </div>
    </div>
</div>

<div class="arrange-banner" id="arrange_banner">
    <span class="glyphicon glyphicon-info-sign"></span>
    <?= lang('Tables.arrange_mode_hint') ?>
</div>

<?php
$groupedZones = [];
if ($selected_zone === 'all') {
    foreach ($tables as $table) {
        $zoneName = ! empty($table['zone']) ? $table['zone'] : 'Tầng 1';
        $groupedZones[$zoneName][] = $table;
    }
} else {
    $groupedZones[$selected_zone] = $tables;
}
?>

<?php foreach ($groupedZones as $zoneName => $zoneTables): ?>
    <?php
    $maxY = 0;
    foreach ($zoneTables as $t) {
        $maxY = max($maxY, (int) $t['y_pos']);
    }
    $canvasMinHeight = max($maxY + 210, $selected_zone === 'all' ? 240 : 620);
    ?>
    <div class="floor-plan-wrapper <?= $selected_zone === 'all' ? 'zone-section' : '' ?>">
        <?php if ($selected_zone === 'all'): ?>
            <div class="zone-section-header">
                <span><span class="glyphicon glyphicon-map-marker"></span> <?= esc($zoneName) ?></span>
                <span class="zone-section-count"><?= count($zoneTables) ?> <?= mb_strtolower(lang('Tables.table')) ?></span>
            </div>
        <?php endif; ?>
        <div class="floor-plan-canvas" style="min-height: <?= $canvasMinHeight ?>px;">
            <?php foreach ($zoneTables as $table): ?>
                <?php
                $isOccupied  = (int) $table['status'] === 1;
                $shapeClass  = 'shape-' . esc($table['shape']);
                $statusClass = $isOccupied ? 'status-occupied' : 'status-empty';
                $sale        = $table['active_sale'];
                ?>
                <div class="table-card <?= $statusClass ?> <?= $shapeClass ?>"
                     id="table_card_<?= $table['dinner_table_id'] ?>"
                     data-id="<?= $table['dinner_table_id'] ?>"
                     data-name="<?= esc($table['name']) ?>"
                     data-status="<?= $table['status'] ?>"
                     data-seats="<?= $table['seats'] ?>"
                     data-shape="<?= esc($table['shape']) ?>"
                     data-zone="<?= esc($table['zone']) ?>"
                     style="left: <?= (int) $table['x_pos'] ?>px; top: <?= (int) $table['y_pos'] ?>px;">
                    <div class="drag-handle-bar">::: KÉO THẢ :::</div>
                    <div class="table-card-header">
                        <span class="table-card-title"><?= esc($table['name']) ?></span>
                        <span class="table-card-seats">
                            <span class="glyphicon glyphicon-user"></span> <?= esc($table['seats']) ?> <?= lang('Tables.seats_unit') ?>
                        </span>
                    </div>
                    <div class="table-card-body">
                        <span class="table-status-badge">
                            <?= $isOccupied ? lang('Tables.occupied') : lang('Tables.empty') ?>
                        </span>
                        <?php if ($isOccupied && $sale !== null): ?>
                            <div class="table-occupied-info">
                                <div class="table-occupied-time">
                                    <span class="glyphicon glyphicon-time"></span> <?= esc($sale['elapsed_formatted']) ?>
                                </div>
                                <div class="table-occupied-items">
                                    <?= esc($sale['total_items']) ?> <?= lang('Tables.items') ?>
                                </div>
                                <div class="table-occupied-total">
                                    <?= to_currency($sale['subtotal']) ?>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="table-empty-graphic">
                                <span class="glyphicon glyphicon-ok-circle" style="font-size: 24px; color: #27ae60;"></span>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="table-card-footer">
                        <span class="glyphicon glyphicon-hand-up"></span> <?= lang('Tables.view_details') ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endforeach; ?>

<!-- Modal 1: Table Action & Order Details Modal -->
<div class="modal fade" id="modal_table_action" tabindex="-1" role="dialog" aria-labelledby="modalTableActionLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title" id="modalTableActionLabel">
                    <span class="glyphicon glyphicon-th"></span>
                    <span id="modal_table_title">Bàn</span>
                </h4>
            </div>
            <div class="modal-body">
                <div class="modal-table-summary">
                    <div>
                        <strong id="modal_summary_zone">Khu vực: Tầng 1</strong> |
                        <span id="modal_summary_seats">4 chỗ</span>
                    </div>
                    <div>
                        <span id="modal_summary_status" class="label label-success">Trống</span>
                    </div>
                </div>

                <!-- Occupied table order details view -->
                <div id="modal_occupied_section" style="display: none;">
                    <h5><strong><?= lang('Tables.order_details') ?></strong></h5>
                    <div id="modal_sale_meta" class="text-muted" style="margin-bottom: 8px; font-size: 12px;"></div>
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped modal-table-items-table">
                            <thead>
                                <tr>
                                    <th><?= lang('Tables.items') ?></th>
                                    <th style="width: 70px; text-align: center;"><?= lang('Tables.items_count') ?></th>
                                    <th style="width: 100px; text-align: right;"><?= lang('Sales.price') ?></th>
                                    <th style="width: 110px; text-align: right;"><?= lang('Sales.sub_total') ?></th>
                                </tr>
                            </thead>
                            <tbody id="modal_items_tbody"></tbody>
                        </table>
                    </div>
                    <div class="modal-table-total-row">
                        <?= lang('Tables.total_amount') ?>: <span id="modal_total_amount">0</span>
                    </div>
                </div>

                <!-- Empty table view info -->
                <div id="modal_empty_section" style="display: none;" class="text-center">
                    <p class="text-success" style="font-size: 16px; margin: 20px 0;">
                        <span class="glyphicon glyphicon-ok-sign"></span>
                        <?= lang('Tables.empty') ?> - <?= lang('Tables.tables_desc') ?>
                    </p>
                </div>
            </div>
            <div class="modal-footer">
                <input type="hidden" id="modal_current_table_id" value="">

                <!-- Action buttons for occupied table -->
                <div id="modal_occupied_buttons" style="display: inline-block;">
                    <a href="#" id="btn_modal_open_sale" class="btn btn-primary btn-sm">
                        <span class="glyphicon glyphicon-pencil"></span> <?= lang('Tables.open_sales') ?>
                    </a>
                    <button type="button" id="btn_modal_release" class="btn btn-warning btn-sm">
                        <span class="glyphicon glyphicon-check"></span> <?= lang('Tables.clean') ?>
                    </button>
                </div>

                <!-- Action buttons for empty table -->
                <div id="modal_empty_buttons" style="display: inline-block;">
                    <a href="#" id="btn_modal_start_sale" class="btn btn-success btn-sm">
                        <span class="glyphicon glyphicon-plus"></span> <?= lang('Tables.open_sales') ?>
                    </a>
                    <button type="button" id="btn_modal_mark_occupied" class="btn btn-info btn-sm">
                        <span class="glyphicon glyphicon-user"></span> <?= lang('Tables.occupied') ?>
                    </button>
                </div>

                <!-- Management buttons -->
                <button type="button" id="btn_modal_edit_table" class="btn btn-default btn-sm">
                    <span class="glyphicon glyphicon-cog"></span> <?= lang('Tables.edit_table') ?>
                </button>
                <button type="button" id="btn_modal_delete_table" class="btn btn-danger btn-sm">
                    <span class="glyphicon glyphicon-trash"></span> <?= lang('Tables.delete') ?>
                </button>
                <button type="button" class="btn btn-default btn-sm" data-dismiss="modal">
                    <?= lang('Tables.close') ?>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal 2: Add / Edit Table Form Modal -->
<div class="modal fade" id="modal_table_form" tabindex="-1" role="dialog" aria-labelledby="modalTableFormLabel">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content">
            <form id="form_save_table" method="post" action="<?= site_url('tables/save-table') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="dinner_table_id" id="form_dinner_table_id" value="-1">
                <input type="hidden" name="x_pos" id="form_x_pos" value="50">
                <input type="hidden" name="y_pos" id="form_y_pos" value="50">

                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                    <h4 class="modal-title" id="modalTableFormLabel">
                        <span id="form_modal_title"><?= lang('Tables.add_table') ?></span>
                    </h4>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="table_name_input"><?= lang('Tables.name') ?> *</label>
                        <input type="text" class="form-control input-sm" id="table_name_input" name="name" required placeholder="Bàn 1, Bàn VIP 2...">
                    </div>
                    <div class="form-group">
                        <label for="table_zone_input"><?= lang('Tables.zone') ?></label>
                        <input type="text" class="form-control input-sm" id="table_zone_input" name="zone" list="zones_datalist" placeholder="Tầng 1, Sân vườn...">
                        <datalist id="zones_datalist">
                            <?php foreach ($zones as $zone): ?>
                                <option value="<?= esc($zone) ?>"></option>
                            <?php endforeach; ?>
                        </datalist>
                    </div>
                    <div class="form-group">
                        <label for="table_seats_input"><?= lang('Tables.seats') ?></label>
                        <input type="number" class="form-control input-sm" id="table_seats_input" name="seats" min="1" max="50" value="4">
                    </div>
                    <div class="form-group">
                        <label for="table_shape_select"><?= lang('Tables.shape') ?></label>
                        <select class="form-control input-sm" id="table_shape_select" name="shape">
                            <option value="square"><?= lang('Tables.square') ?></option>
                            <option value="circle"><?= lang('Tables.circle') ?></option>
                            <option value="rectangle"><?= lang('Tables.rectangle') ?></option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary btn-sm">
                        <span class="glyphicon glyphicon-ok"></span> <?= lang('Tables.save') ?>
                    </button>
                    <button type="button" class="btn btn-default btn-sm" data-dismiss="modal">
                        <?= lang('Tables.close') ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script type="text/javascript">
$(document).ready(function() {
    let isArrangeMode = false;
    let pendingMoves = {};
    const selectedZone = "<?= esc($selected_zone) ?>";

    const initDraggables = function() {
        $(".table-card").draggable({
            containment: "parent",
            grid: [10, 10],
            scroll: false,
            disabled: !isArrangeMode,
            stop: function(event, ui) {
                const tableId = $(this).data("id");
                pendingMoves[tableId] = {
                    id: tableId,
                    x: Math.round(ui.position.left),
                    y: Math.round(ui.position.top)
                };
                $("#btn_save_positions").show();
            }
        });
    };

    initDraggables();

    $("#btn_toggle_arrange").on("click", function() {
        isArrangeMode = !isArrangeMode;

        if (isArrangeMode) {
            $("body").addClass("arrange-mode");
            $("#arrange_banner").slideDown(200);
            $("#arrange_btn_text").text("<?= lang('Tables.close') ?>");
            $(this).removeClass("btn-default").addClass("btn-warning");
            $("#btn_save_positions, #btn_auto_arrange").show();
            $(".table-card").draggable("enable");
        } else {
            $("body").removeClass("arrange-mode");
            $("#arrange_banner").slideUp(200);
            $("#arrange_btn_text").text("<?= lang('Tables.arrange_mode') ?>");
            $(this).removeClass("btn-warning").addClass("btn-default");
            $(".table-card").draggable("disable");

            if (Object.keys(pendingMoves).length > 0) {
                savePositions();
            } else {
                $("#btn_save_positions, #btn_auto_arrange").hide();
            }
        }
    });

    const savePositions = function() {
        const positionsList = Object.values(pendingMoves);
        if (positionsList.length === 0) {
            $("#btn_save_positions").hide();
            return;
        }

        $.ajax({
            url: "<?= site_url('tables/save-position') ?>",
            type: "POST",
            dataType: "json",
            data: {
                positions: positionsList,
                "<?= csrf_token() ?>": "<?= csrf_hash() ?>"
            },
            success: function(response) {
                if (response.success) {
                    pendingMoves = {};
                    $("#btn_save_positions").hide();
                    $.notify({ message: response.message || "<?= lang('Tables.position_saved') ?>" }, { type: "success" });
                }
            },
            error: function() {
                $.notify({ message: "<?= lang('Tables.error_saving') ?>" }, { type: "danger" });
            }
        });
    };

    $("#btn_save_positions").on("click", savePositions);

    $("#btn_auto_arrange").on("click", function() {
        if (!confirm("Tự động sắp xếp lại vị trí các bàn thành lưới ngăn nắp?")) {
            return;
        }

        $.ajax({
            url: "<?= site_url('tables/auto-arrange') ?>",
            type: "POST",
            dataType: "json",
            data: {
                zone: selectedZone,
                "<?= csrf_token() ?>": "<?= csrf_hash() ?>"
            },
            success: function(response) {
                if (response.success) {
                    location.reload();
                }
            }
        });
    });

    $(document).on("click", ".table-card", function(e) {
        if (isArrangeMode) {
            return;
        }

        const tableId = $(this).data("id");
        openTableActionModal(tableId);
    });

    const openTableActionModal = function(tableId) {
        $("#modal_current_table_id").val(tableId);

        $.ajax({
            url: "<?= site_url('tables/details/') ?>/" + tableId,
            type: "GET",
            dataType: "json",
            success: function(res) {
                if (!res.success || !res.table) {
                    return;
                }

                const table = res.table;
                const isOccupied = parseInt(table.status) === 1;

                $("#modal_table_title").text(table.name);
                $("#modal_summary_zone").text("Khu vực: " + (table.zone || "Tầng 1"));
                $("#modal_summary_seats").text((table.seats || 4) + " <?= lang('Tables.seats_unit') ?>");

                $("#btn_modal_open_sale").attr("href", "<?= site_url('tables/select/') ?>/" + tableId);
                $("#btn_modal_start_sale").attr("href", "<?= site_url('tables/select/') ?>/" + tableId);

                if (isOccupied) {
                    $("#modal_summary_status").removeClass("label-success").addClass("label-danger").text("<?= lang('Tables.occupied') ?>");
                    $("#modal_occupied_section").show();
                    $("#modal_empty_section").hide();
                    $("#modal_occupied_buttons").show();
                    $("#modal_empty_buttons").hide();

                    const sale = table.active_sale;
                    if (sale) {
                        let metaText = "Đơn #" + sale.sale_id + " · Thời gian ngồi: " + (sale.elapsed_formatted || "0 phút");
                        if (sale.employee_first_name) {
                            metaText += " · Phục vụ: " + sale.employee_first_name + " " + (sale.employee_last_name || "");
                        }
                        $("#modal_sale_meta").text(metaText);

                        let tbodyHtml = "";
                        if (sale.items && sale.items.length > 0) {
                            sale.items.forEach(function(item) {
                                tbodyHtml += "<tr>"
                                    + "<td><strong>" + escapeHtml(item.name) + "</strong></td>"
                                    + "<td style='text-align: center;'>" + item.quantity + "</td>"
                                    + "<td style='text-align: right;'>" + formatCurrency(item.unit_price) + "</td>"
                                    + "<td style='text-align: right; font-weight: bold;'>" + formatCurrency(item.total) + "</td>"
                                    + "</tr>";
                            });
                        } else {
                            tbodyHtml = "<tr><td colspan='4' class='text-center text-muted'><?= lang('Tables.no_items') ?></td></tr>";
                        }
                        $("#modal_items_tbody").html(tbodyHtml);
                        $("#modal_total_amount").text(formatCurrency(sale.subtotal || 0));
                    }
                } else {
                    $("#modal_summary_status").removeClass("label-danger").addClass("label-success").text("<?= lang('Tables.empty') ?>");
                    $("#modal_occupied_section").hide();
                    $("#modal_empty_section").show();
                    $("#modal_occupied_buttons").hide();
                    $("#modal_empty_buttons").show();
                }

                $("#modal_table_action").modal("show");
            }
        });
    };

    $("#btn_modal_release").on("click", function() {
        const tableId = $("#modal_current_table_id").val();
        if (!confirm("<?= lang('Tables.confirm_release') ?>")) {
            return;
        }

        $.ajax({
            url: "<?= site_url('tables/release/') ?>/" + tableId,
            type: "POST",
            dataType: "json",
            data: { "<?= csrf_token() ?>": "<?= csrf_hash() ?>" },
            success: function(res) {
                if (res.success) {
                    $("#modal_table_action").modal("hide");
                    refreshMapData();
                }
            }
        });
    });

    $("#btn_modal_mark_occupied").on("click", function() {
        const tableId = $("#modal_current_table_id").val();

        $.ajax({
            url: "<?= site_url('tables/change-status') ?>",
            type: "POST",
            dataType: "json",
            data: {
                table_id: tableId,
                status: 1,
                "<?= csrf_token() ?>": "<?= csrf_hash() ?>"
            },
            success: function(res) {
                if (res.success) {
                    $("#modal_table_action").modal("hide");
                    refreshMapData();
                }
            }
        });
    });

    $("#btn_add_table").on("click", function() {
        $("#form_modal_title").text("<?= lang('Tables.add_table') ?>");
        $("#form_dinner_table_id").val("-1");
        $("#table_name_input").val("");
        $("#table_zone_input").val(selectedZone !== "all" ? selectedZone : "Tầng 1");
        $("#table_seats_input").val("4");
        $("#table_shape_select").val("square");
        $("#modal_table_form").modal("show");
    });

    $("#btn_modal_edit_table").on("click", function() {
        const tableId = $("#modal_current_table_id").val();
        const card = $("#table_card_" + tableId);

        $("#form_modal_title").text("<?= lang('Tables.edit_table') ?>");
        $("#form_dinner_table_id").val(tableId);
        $("#table_name_input").val(card.data("name"));
        $("#table_zone_input").val(card.data("zone"));
        $("#table_seats_input").val(card.data("seats"));
        $("#table_shape_select").val(card.data("shape"));

        $("#modal_table_action").modal("hide");
        $("#modal_table_form").modal("show");
    });

    $("#form_save_table").on("submit", function(e) {
        e.preventDefault();

        $.ajax({
            url: $(this).attr("action"),
            type: "POST",
            dataType: "json",
            data: $(this).serialize(),
            success: function(res) {
                if (res.success) {
                    $("#modal_table_form").modal("hide");
                    $.notify({ message: res.message || "<?= lang('Tables.save_success') ?>" }, { type: "success" });
                    setTimeout(function() { location.reload(); }, 600);
                }
            },
            error: function(xhr) {
                const res = xhr.responseJSON;
                $.notify({ message: (res && res.message) ? res.message : "<?= lang('Tables.error_saving') ?>" }, { type: "danger" });
            }
        });
    });

    $("#btn_modal_delete_table").on("click", function() {
        const tableId = $("#modal_current_table_id").val();
        if (!confirm("<?= lang('Tables.confirm_delete') ?>")) {
            return;
        }

        $.ajax({
            url: "<?= site_url('tables/delete-table/') ?>/" + tableId,
            type: "POST",
            dataType: "json",
            data: { "<?= csrf_token() ?>": "<?= csrf_hash() ?>" },
            success: function(res) {
                if (res.success) {
                    $("#modal_table_action").modal("hide");
                    $("#table_card_" + tableId).fadeOut(300, function() {
                        $(this).remove();
                        refreshMapData();
                    });
                }
            }
        });
    });

    const refreshMapData = function() {
        $.ajax({
            url: "<?= site_url('tables/tables-json') ?>?zone=" + encodeURIComponent(selectedZone),
            type: "GET",
            dataType: "json",
            success: function(res) {
                if (!res.success) {
                    return;
                }

                if (res.stats) {
                    $("#stat_total").text(res.stats.total);
                    $("#stat_empty").text(res.stats.empty);
                    $("#stat_occupied").text(res.stats.occupied);
                    $("#stat_rate").text(res.stats.occupancy_rate + "%");
                }

                if (res.tables && !isArrangeMode) {
                    res.tables.forEach(function(tbl) {
                        const card = $("#table_card_" + tbl.dinner_table_id);
                        if (card.length > 0) {
                            const isOccupied = parseInt(tbl.status) === 1;
                            card.data("status", tbl.status);

                            if (isOccupied) {
                                card.removeClass("status-empty").addClass("status-occupied");
                                card.find(".table-status-badge").text("<?= lang('Tables.occupied') ?>");

                                if (tbl.active_sale) {
                                    const sale = tbl.active_sale;
                                    const bodyContent = "<div class='table-occupied-info'>"
                                        + "<div class='table-occupied-time'><span class='glyphicon glyphicon-time'></span> " + escapeHtml(sale.elapsed_formatted) + "</div>"
                                        + "<div class='table-occupied-items'>" + sale.total_items + " <?= lang('Tables.items') ?></div>"
                                        + "<div class='table-occupied-total'>" + formatCurrency(sale.subtotal) + "</div>"
                                        + "</div>";
                                    card.find(".table-card-body").html("<span class='table-status-badge'><?= lang('Tables.occupied') ?></span>" + bodyContent);
                                }
                            } else {
                                card.removeClass("status-occupied").addClass("status-empty");
                                card.find(".table-card-body").html("<span class='table-status-badge'><?= lang('Tables.empty') ?></span>"
                                    + "<div class='table-empty-graphic'><span class='glyphicon glyphicon-ok-circle' style='font-size: 24px; color: #27ae60;'></span>"
                                    + "<div style='font-size: 11px; margin-top: 4px;'><?= lang('Tables.empty') ?></div></div>");
                            }
                        }
                    });
                }
            }
        });
    };

    $("#btn_refresh").on("click", function() {
        $(this).find(".glyphicon").addClass("glyphicon-refresh-animate");
        refreshMapData();
        setTimeout(function() {
            $("#btn_refresh .glyphicon").removeClass("glyphicon-refresh-animate");
        }, 500);
    });

    setInterval(function() {
        if (!isArrangeMode) {
            refreshMapData();
        }
    }, 30000);

    const escapeHtml = function(text) {
        if (!text) return "";
        return $("<div>").text(text).html();
    };

    const formatCurrency = function(amount) {
        const num = parseFloat(amount) || 0;
        return num.toLocaleString("vi-VN") + " đ";
    };
});
</script>

<?= view('partial/footer') ?>
