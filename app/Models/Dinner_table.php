<?php

namespace App\Models;

use CodeIgniter\Database\ResultInterface;
use CodeIgniter\Model;

class Dinner_table extends Model
{
    public const SHARED_TABLE_MAX_ID = 2;

    protected $table            = 'dinner_tables';
    protected $primaryKey       = 'dinner_table_id';
    protected $useAutoIncrement = true;
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'name',
        'status',
        'deleted',
        'x_pos',
        'y_pos',
        'seats',
        'shape',
        'zone',
    ];

    public function exists(int $dinnerTableId): bool
    {
        $builder = $this->db->table($this->table);
        $builder->where('dinner_table_id', $dinnerTableId);

        return $builder->get()->getNumRows() >= 1;
    }

    public function save_value(array $tableData, int $dinnerTableId): bool
    {
        $tableDataToSave = ['name' => $tableData['name'], 'deleted' => 0];

        $builder = $this->db->table($this->table);
        if (! $this->exists($dinnerTableId)) {
            return $builder->insert($tableDataToSave);
        }

        $builder->where('dinner_table_id', $dinnerTableId);

        return $builder->update($tableDataToSave);
    }

    public function get_empty_tables(?int $currentDinnerTableId): array
    {
        $builder = $this->db->table($this->table);
        $builder->where('status', 0);
        $builder->orWhere('dinner_table_id', $currentDinnerTableId);
        $builder->where('deleted', 0);

        $emptyTables = $builder->get()->getResultArray();

        $emptyTablesList = [];

        foreach ($emptyTables as $emptyTable) {
            $emptyTablesList[$emptyTable['dinner_table_id']] = $emptyTable['name'];
        }

        return $emptyTablesList;
    }

    public function get_name(?string $dinnerTableId): string
    {
        if (empty($dinnerTableId)) {
            return '';
        }

        $builder = $this->db->table($this->table);
        $builder->where('dinner_table_id', $dinnerTableId);
        $row = $builder->get()->getRow();

        return $row !== null ? $row->name : '';
    }

    public function is_occupied(int $dinnerTableId): bool
    {
        if (empty($dinnerTableId)) {
            return false;
        }

        $builder = $this->db->table($this->table);
        $builder->where('dinner_table_id', $dinnerTableId);
        $row = $builder->get()->getRow();

        return $row !== null && (int) $row->status === 1;
    }

    public function get_all(): ResultInterface
    {
        $builder = $this->db->table($this->table);
        $builder->where('deleted', 0);

        return $builder->get();
    }

    public function delete($dinnerTableId = null, bool $purge = false): bool
    {
        $builder = $this->db->table($this->table);
        $builder->where('dinner_table_id', $dinnerTableId);

        return $builder->update(['deleted' => 1]);
    }

    public function occupy(int $dinnerTableId): bool
    {
        if ($dinnerTableId > 2) {
            $builder = $this->db->table($this->table);
            $builder->where('dinner_table_id', $dinnerTableId);

            return $builder->update(['status' => 1]);
        }

        return true;
    }

    public function release(int $dinnerTableId): bool
    {
        if ($dinnerTableId > 2) {
            $builder = $this->db->table($this->table);
            $builder->where('dinner_table_id', $dinnerTableId);

            return $builder->update(['status' => 0]);
        }

        return true;
    }

    public function swap_tables(int $releaseDinnerTableId, int $occupyDinnerTableId): bool
    {
        return $this->release($releaseDinnerTableId) && $this->occupy($occupyDinnerTableId);
    }

    public function updatePosition(int $dinnerTableId, int $xPos, int $yPos): bool
    {
        $builder = $this->db->table($this->table);
        $builder->where('dinner_table_id', $dinnerTableId);

        return $builder->update([
            'x_pos' => max(0, $xPos),
            'y_pos' => max(0, $yPos),
        ]);
    }

    public function getZones(): array
    {
        $builder = $this->db->table($this->table);
        $builder->select('zone');
        $builder->where('deleted', 0);
        $builder->where('dinner_table_id >', 2);
        $builder->groupBy('zone');
        $builder->orderBy('zone', 'ASC');

        $rows  = $builder->get()->getResultArray();
        $zones = [];

        foreach ($rows as $row) {
            $zoneName = ! empty($row['zone']) ? trim($row['zone']) : 'Tầng 1';
            if (! in_array($zoneName, $zones, true)) {
                $zones[] = $zoneName;
            }
        }

        if (empty($zones)) {
            $zones[] = 'Tầng 1';
        }

        return $zones;
    }

    public function getActiveSuspendedSale(int $dinnerTableId): ?array
    {
        $builder = $this->db->table('sales');
        $builder->select('sales.sale_id, sales.sale_time, sales.comment, sales.customer_id, sales.employee_id, '
            . 'cust.first_name AS customer_first_name, cust.last_name AS customer_last_name, '
            . 'emp.first_name AS employee_first_name, emp.last_name AS employee_last_name');
        $builder->join('people AS cust', 'cust.person_id = sales.customer_id', 'left');
        $builder->join('people AS emp', 'emp.person_id = sales.employee_id', 'left');
        $builder->where('sales.dinner_table_id', $dinnerTableId);
        $builder->where('sales.sale_status', SUSPENDED);
        $builder->orderBy('sales.sale_id', 'DESC');
        $sale = $builder->get(1)->getRowArray();

        if ($sale === null) {
            return null;
        }

        $itemsBuilder = $this->db->table('sales_items');
        $itemsBuilder->select('sales_items.quantity_purchased, sales_items.item_unit_price, sales_items.discount, sales_items.discount_type, items.name AS item_name');
        $itemsBuilder->join('items', 'items.item_id = sales_items.item_id', 'left');
        $itemsBuilder->where('sales_items.sale_id', $sale['sale_id']);
        $itemsBuilder->orderBy('sales_items.line', 'ASC');
        $itemsResult = $itemsBuilder->get();
        $saleItems   = $itemsResult ? $itemsResult->getResultArray() : [];

        $subtotal       = 0.0;
        $totalItems     = 0;
        $formattedItems = [];

        foreach ($saleItems as $item) {
            $qty          = (float) $item['quantity_purchased'];
            $price        = (float) $item['item_unit_price'];
            $discount     = (float) $item['discount'];
            $discountType = (int) ($item['discount_type'] ?? 0);
            $lineTotal    = $discountType === FIXED
                ? max(0.0, ($qty * $price) - $discount)
                : $qty * $price * (1 - $discount / 100);

            $subtotal += $lineTotal;
            $totalItems += $qty;

            $formattedItems[] = [
                'name'       => $item['item_name'] ?? 'Món',
                'quantity'   => $qty,
                'unit_price' => $price,
                'total'      => $lineTotal,
            ];
        }

        $sale['items']       = $formattedItems;
        $sale['subtotal']    = $subtotal;
        $sale['total_items'] = $totalItems;

        $saleTimestamp  = strtotime($sale['sale_time']);
        $minutesElapsed = max(0, (int) round((time() - $saleTimestamp) / 60));
        if ($minutesElapsed < 60) {
            $sale['elapsed_formatted'] = $minutesElapsed . ' phút';
        } else {
            $hours                     = intdiv($minutesElapsed, 60);
            $mins                      = $minutesElapsed % 60;
            $sale['elapsed_formatted'] = $hours . 'h ' . ($mins > 0 ? $mins . 'm' : '');
        }

        return $sale;
    }

    public function getActiveTablesWithSales(?string $zone = null): array
    {
        $builder = $this->db->table($this->table);
        $builder->where('deleted', 0);
        $builder->where('dinner_table_id >', 2);

        if (! empty($zone) && $zone !== 'all') {
            $builder->where('zone', $zone);
        }

        $builder->orderBy('zone', 'ASC');
        $builder->orderBy('dinner_table_id', 'ASC');

        $tables = $builder->get()->getResultArray();

        $totalTables   = count($tables);
        $occupiedCount = 0;
        $emptyCount    = 0;

        $processedTables = [];
        $zoneIndices     = [];

        foreach ($tables as $table) {
            $tableId                 = (int) $table['dinner_table_id'];
            $status                  = (int) $table['status'];
            $tableZone               = ! empty($table['zone']) ? $table['zone'] : 'Tầng 1';
            $zoneIndex               = $zoneIndices[$tableZone] ?? 0;
            $zoneIndices[$tableZone] = $zoneIndex + 1;

            $xPos = isset($table['x_pos']) ? (int) $table['x_pos'] : 0;
            $yPos = isset($table['y_pos']) ? (int) $table['y_pos'] : 0;

            if ($xPos === 0 && $yPos === 0) {
                $col  = $zoneIndex % 4;
                $row  = intdiv($zoneIndex, 4);
                $xPos = 30 + $col * 220;
                $yPos = 30 + $row * 190;
            }

            $seats = isset($table['seats']) ? (int) $table['seats'] : 4;
            $shape = ! empty($table['shape']) ? $table['shape'] : 'square';

            $saleData = null;
            if ($status === 1) {
                $occupiedCount++;
                $saleData = $this->getActiveSuspendedSale($tableId);
            } else {
                $emptyCount++;
            }

            $processedTables[] = [
                'dinner_table_id' => $tableId,
                'name'            => $table['name'],
                'status'          => $status,
                'x_pos'           => $xPos,
                'y_pos'           => $yPos,
                'seats'           => $seats,
                'shape'           => $shape,
                'zone'            => $tableZone,
                'active_sale'     => $saleData,
            ];
        }

        $occupancyRate = $totalTables > 0 ? (int) round(($occupiedCount / $totalTables) * 100) : 0;

        return [
            'tables' => $processedTables,
            'stats'  => [
                'total'          => $totalTables,
                'occupied'       => $occupiedCount,
                'empty'          => $emptyCount,
                'occupancy_rate' => $occupancyRate,
            ],
        ];
    }

    public function getTableDetails(int $dinnerTableId): ?array
    {
        $builder = $this->db->table($this->table);
        $builder->where('dinner_table_id', $dinnerTableId);
        $builder->where('deleted', 0);
        $table = $builder->get()->getRowArray();

        if ($table === null) {
            return null;
        }

        $table['active_sale'] = (int) $table['status'] === 1 ? $this->getActiveSuspendedSale($dinnerTableId) : null;

        return $table;
    }

    public function saveTable(array $tableData, int $dinnerTableId = NEW_ENTRY): bool|int
    {
        $saveData = [
            'name'    => $tableData['name'],
            'seats'   => isset($tableData['seats']) ? (int) $tableData['seats'] : 4,
            'shape'   => ! empty($tableData['shape']) ? $tableData['shape'] : 'square',
            'zone'    => ! empty($tableData['zone']) ? trim($tableData['zone']) : 'Tầng 1',
            'deleted' => 0,
        ];

        if (isset($tableData['x_pos'])) {
            $saveData['x_pos'] = (int) $tableData['x_pos'];
        }
        if (isset($tableData['y_pos'])) {
            $saveData['y_pos'] = (int) $tableData['y_pos'];
        }

        $builder = $this->db->table($this->table);

        if ($dinnerTableId === NEW_ENTRY || $dinnerTableId <= 0 || ! $this->exists($dinnerTableId)) {
            $saveData['status'] = 0;
            if ($builder->insert($saveData)) {
                return (int) $this->db->insertID();
            }

            return false;
        }

        $builder->where('dinner_table_id', $dinnerTableId);

        return $builder->update($saveData) ? $dinnerTableId : false;
    }

    public function changeStatus(int $dinnerTableId, int $status): bool
    {
        return $status === 1 ? $this->occupy($dinnerTableId) : $this->release($dinnerTableId);
    }

    public function autoArrangePositions(?string $zone = null): bool
    {
        $builder = $this->db->table($this->table);
        $builder->where('deleted', 0);
        $builder->where('dinner_table_id >', 2);

        if (! empty($zone) && $zone !== 'all') {
            $builder->where('zone', $zone);
        }

        $builder->orderBy('zone', 'ASC');
        $builder->orderBy('dinner_table_id', 'ASC');

        $tables = $builder->get()->getResultArray();

        $zoneIndices = [];

        foreach ($tables as $table) {
            $tableZone               = ! empty($table['zone']) ? $table['zone'] : 'Tầng 1';
            $zoneIndex               = $zoneIndices[$tableZone] ?? 0;
            $zoneIndices[$tableZone] = $zoneIndex + 1;

            $col  = $zoneIndex % 4;
            $row  = intdiv($zoneIndex, 4);
            $xPos = 30 + $col * 220;
            $yPos = 30 + $row * 190;

            $this->updatePosition((int) $table['dinner_table_id'], $xPos, $yPos);
        }

        return true;
    }

    /**
     * A table can receive an order when it exists, is not deleted and is either free or one of the
     * shared Delivery/Take Away "tables", which are never marked as occupied.
     */
    public function isAvailable(int $dinnerTableId): bool
    {
        $table = $this->db->table('dinner_tables')
            ->where('dinner_table_id', $dinnerTableId)
            ->where('deleted', 0)
            ->get()
            ->getRow();

        if ($table === null) {
            return false;
        }

        return $dinnerTableId <= self::SHARED_TABLE_MAX_ID || (int) $table->status === 0;
    }
}
