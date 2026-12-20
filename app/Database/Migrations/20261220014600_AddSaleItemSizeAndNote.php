<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddSaleItemSizeAndNote extends Migration
{
    public function up(): void
    {
        if (! $this->db->tableExists('sales_items')) {
            return;
        }

        $fields = [];

        if (! $this->db->fieldExists('item_size', 'sales_items')) {
            $fields['item_size'] = [
                'type'       => 'VARCHAR',
                'constraint' => 16,
                'null'       => true,
                'default'    => null,
            ];
        }

        if (! $this->db->fieldExists('size_price_delta', 'sales_items')) {
            $fields['size_price_delta'] = [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'null'       => false,
                'default'    => 0,
            ];
        }

        if (! $this->db->fieldExists('item_note', 'sales_items')) {
            $fields['item_note'] = [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'default'    => null,
            ];
        }

        if ($fields !== []) {
            $this->forge->addColumn('sales_items', $fields);
        }
    }

    public function down(): void
    {
        if (! $this->db->tableExists('sales_items')) {
            return;
        }

        foreach (['item_size', 'size_price_delta', 'item_note'] as $field) {
            if ($this->db->fieldExists($field, 'sales_items')) {
                $this->forge->dropColumn('sales_items', $field);
            }
        }
    }
}
