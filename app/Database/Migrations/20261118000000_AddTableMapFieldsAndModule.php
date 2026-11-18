<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddTableMapFieldsAndModule extends Migration
{
    /**
     * Perform migration step.
     */
    public function up(): void
    {
        if (!$this->db->fieldExists('x_pos', 'dinner_tables')) {
            $this->forge->addColumn('dinner_tables', [
                'x_pos' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'null'       => true,
                    'default'    => 0,
                    'after'      => 'status',
                ],
                'y_pos' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'null'       => true,
                    'default'    => 0,
                    'after'      => 'x_pos',
                ],
                'seats' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'null'       => false,
                    'default'    => 4,
                    'after'      => 'y_pos',
                ],
                'shape' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 20,
                    'null'       => false,
                    'default'    => 'square',
                    'after'      => 'seats',
                ],
                'zone' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 50,
                    'null'       => false,
                    'default'    => 'Tầng 1',
                    'after'      => 'shape',
                ],
            ]);
        }

        $modulesBuilder = $this->db->table('modules');
        $moduleExists = $modulesBuilder->where('module_id', 'tables')->countAllResults() > 0;
        if (!$moduleExists) {
            $modulesBuilder->insert([
                'name_lang_key' => 'module_tables',
                'desc_lang_key' => 'module_tables_desc',
                'sort'          => 65,
                'module_id'     => 'tables',
            ]);
        }

        $permissionsBuilder = $this->db->table('permissions');
        $permExists = $permissionsBuilder->where('permission_id', 'tables')->countAllResults() > 0;
        if (!$permExists) {
            $permissionsBuilder->insert([
                'permission_id' => 'tables',
                'module_id'     => 'tables',
            ]);
        }

        $grantsBuilder = $this->db->table('grants');
        $grantExists = $grantsBuilder->where('permission_id', 'tables')->where('person_id', 1)->countAllResults() > 0;
        if (!$grantExists) {
            $grantsBuilder->insert([
                'permission_id' => 'tables',
                'person_id'     => 1,
                'menu_group'    => 'home',
            ]);
        }

        $tablesCount = $this->db->table('dinner_tables')->where('dinner_table_id >', 2)->countAllResults();
        if ($tablesCount === 0) {
            $sampleTables = [
                ['name' => 'Bàn 1', 'status' => 0, 'deleted' => 0, 'x_pos' => 30,  'y_pos' => 30,  'seats' => 4, 'shape' => 'square',    'zone' => 'Tầng 1'],
                ['name' => 'Bàn 2', 'status' => 0, 'deleted' => 0, 'x_pos' => 250, 'y_pos' => 30,  'seats' => 4, 'shape' => 'square',    'zone' => 'Tầng 1'],
                ['name' => 'Bàn 3', 'status' => 0, 'deleted' => 0, 'x_pos' => 470, 'y_pos' => 30,  'seats' => 2, 'shape' => 'circle',    'zone' => 'Tầng 1'],
                ['name' => 'Bàn 4', 'status' => 0, 'deleted' => 0, 'x_pos' => 690, 'y_pos' => 30,  'seats' => 6, 'shape' => 'rectangle', 'zone' => 'Tầng 1'],
                ['name' => 'Bàn 5', 'status' => 0, 'deleted' => 0, 'x_pos' => 30,  'y_pos' => 220, 'seats' => 4, 'shape' => 'square',    'zone' => 'Tầng 1'],
                ['name' => 'Bàn 6', 'status' => 0, 'deleted' => 0, 'x_pos' => 250, 'y_pos' => 220, 'seats' => 4, 'shape' => 'circle',    'zone' => 'Tầng 1'],
                ['name' => 'Bàn 7', 'status' => 0, 'deleted' => 0, 'x_pos' => 30,  'y_pos' => 30,  'seats' => 4, 'shape' => 'circle',    'zone' => 'Sân vườn'],
                ['name' => 'Bàn 8', 'status' => 0, 'deleted' => 0, 'x_pos' => 250, 'y_pos' => 30,  'seats' => 4, 'shape' => 'square',    'zone' => 'Sân vườn'],
                ['name' => 'Bàn 9', 'status' => 0, 'deleted' => 0, 'x_pos' => 470, 'y_pos' => 30,  'seats' => 6, 'shape' => 'rectangle', 'zone' => 'Sân vườn'],
            ];

            $this->db->table('dinner_tables')->insertBatch($sampleTables);
        }
    }

    /**
     * Revert migration step.
     */
    public function down(): void
    {
        $this->db->table('grants')->where('permission_id', 'tables')->delete();
        $this->db->table('permissions')->where('permission_id', 'tables')->delete();
        $this->db->table('modules')->where('module_id', 'tables')->delete();

        if ($this->db->fieldExists('x_pos', 'dinner_tables')) {
            $this->forge->dropColumn('dinner_tables', ['x_pos', 'y_pos', 'seats', 'shape', 'zone']);
        }
    }
}
