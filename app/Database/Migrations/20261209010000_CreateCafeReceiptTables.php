<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

class CreateCafeReceiptTables extends Migration
{
    public function up(): void
    {
        $receipts = $this->db->prefixTable('cafe_receipts');
        $events   = $this->db->prefixTable('cafe_receipt_events');

        $this->db->query("CREATE TABLE IF NOT EXISTS {$receipts} (
            receipt_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            sale_id INT NOT NULL,
            public_token CHAR(40) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
            snapshot_json LONGTEXT NOT NULL,
            snapshot_hmac CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
            issued_at DATETIME NOT NULL,
            issued_by INT NOT NULL,
            status VARCHAR(16) NOT NULL DEFAULT 'issued',
            PRIMARY KEY (receipt_id),
            UNIQUE KEY m4_sale (sale_id),
            UNIQUE KEY m4_token (public_token)
        ) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4");
        $this->db->query("CREATE TABLE IF NOT EXISTS {$events} (
            event_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            receipt_id INT UNSIGNED NOT NULL,
            event_type VARCHAR(32) NOT NULL,
            employee_id INT NOT NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (event_id),
            KEY m4_receipt (receipt_id),
            FOREIGN KEY (receipt_id) REFERENCES {$receipts}(receipt_id) ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4");

        $columns = [
            'cafe_receipts'       => ['receipt_id', 'sale_id', 'public_token', 'snapshot_json', 'snapshot_hmac', 'issued_at', 'issued_by', 'status'],
            'cafe_receipt_events' => ['event_id', 'receipt_id', 'event_type', 'employee_id', 'created_at'],
        ];

        foreach ($columns as $table => $required) {
            if (array_diff($required, $this->db->getFieldNames($table))) {
                throw new RuntimeException('Incompatible receipt table: ' . $table);
            }
        }

        $indexes = $this->db->query(
            'SELECT MIN(COLUMN_NAME) AS col FROM information_schema.statistics
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND NON_UNIQUE = 0
             GROUP BY INDEX_NAME HAVING COUNT(*) = 1',
            [$receipts],
        )->getResultArray();
        if (array_diff(['sale_id', 'public_token'], array_column($indexes, 'col'))) {
            throw new RuntimeException('Missing unique keys in the receipt table.');
        }
    }

    public function down(): void
    {
        // Keep issued receipts and pre-existing tables from an earlier local installation.
    }
}
