<?php

namespace Tests\Support;

use App\Models\Appconfig;
use Config\Database;
use Config\OSPOS;

trait DinnerTableFixtureTrait
{
    protected function setDinnerTablesEnabled(bool $enabled): void
    {
        model(Appconfig::class)->save(['dinner_table_enable' => $enabled ? '1' : '0']);
        config(OSPOS::class)->update_settings();
    }

    protected function createDinnerTable(bool $occupied = false, bool $deleted = false): int
    {
        $db = Database::connect();

        $db->table('dinner_tables')->insert([
            'name'    => 'Table ' . uniqid(),
            'status'  => $occupied ? 1 : 0,
            'deleted' => $deleted ? 1 : 0,
        ]);

        return (int) $db->insertID();
    }

    /**
     * Inserts a suspended sale sitting at the given table and marks the table as occupied,
     * which is the state Sale::save_value() leaves behind when an order is suspended.
     *
     * @param array<int, string> $lines item_id => quantity
     */
    protected function createSuspendedSaleAtTable(int $employeeId, int $tableId, array $lines, string $comment = ''): int
    {
        $db = Database::connect();

        $db->table('sales')->insert([
            'sale_time'       => date('Y-m-d H:i:s'),
            'customer_id'     => null,
            'employee_id'     => $employeeId,
            'comment'         => $comment,
            'invoice_number'  => null,
            'sale_status'     => SUSPENDED,
            'dinner_table_id' => $tableId,
        ]);
        $saleId = (int) $db->insertID();

        $line = 1;
        foreach ($lines as $itemId => $quantity) {
            $db->table('sales_items')->insert([
                'sale_id'            => $saleId,
                'item_id'            => $itemId,
                'line'               => $line++,
                'quantity_purchased' => $quantity,
                'item_cost_price'    => 1,
                'item_unit_price'    => 5,
                'item_location'      => 1,
            ]);
        }

        $db->table('dinner_tables')->where('dinner_table_id', $tableId)->update(['status' => 1]);

        return $saleId;
    }

    protected function getDinnerTableStatus(int $tableId): int
    {
        return (int) Database::connect()->table('dinner_tables')
            ->where('dinner_table_id', $tableId)
            ->get()
            ->getRow()
            ->status;
    }

    protected function getSaleRow(int $saleId): object
    {
        return Database::connect()->table('sales')
            ->where('sale_id', $saleId)
            ->get()
            ->getRow();
    }
}
