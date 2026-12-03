<?php

namespace Tests\Models;

use App\Models\Dinner_table;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Config\Database;
use Tests\Support\DatabaseBootstrapTrait;
use Tests\Support\DinnerTableFixtureTrait;

class Dinner_tableTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use DatabaseBootstrapTrait;
    use DinnerTableFixtureTrait;

    protected $migrate     = true;
    protected $migrateOnce = true;
    protected $seedOnce    = true;
    protected $refresh     = false;
    protected $namespace   = null;

    private Dinner_table $dinnerTable;

    protected function setUp(): void
    {
        $this->resetDatabaseOnce();

        parent::setUp();

        $this->dinnerTable = model(Dinner_table::class);
    }

    public function testIsAvailable_AcceptsFreeTable(): void
    {
        $tableId = $this->createDinnerTable();

        $this->assertTrue($this->dinnerTable->isAvailable($tableId));
    }

    public function testIsAvailable_RejectsOccupiedTable(): void
    {
        $tableId = $this->createDinnerTable(occupied: true);

        $this->assertFalse($this->dinnerTable->isAvailable($tableId));
    }

    public function testIsAvailable_RejectsDeletedTable(): void
    {
        $tableId = $this->createDinnerTable(deleted: true);

        $this->assertFalse($this->dinnerTable->isAvailable($tableId));
    }

    public function testIsAvailable_RejectsUnknownTable(): void
    {
        $this->assertFalse($this->dinnerTable->isAvailable(999999));
    }

    public function testIsAvailable_AcceptsSharedTakeAwayTableEvenWhenFlaggedOccupied(): void
    {
        $tables = Database::connect()->table('dinner_tables');
        $tables->where('dinner_table_id', Dinner_table::SHARED_TABLE_MAX_ID)->update(['status' => 1]);

        try {
            $this->assertTrue($this->dinnerTable->isAvailable(Dinner_table::SHARED_TABLE_MAX_ID));
        } finally {
            $tables->where('dinner_table_id', Dinner_table::SHARED_TABLE_MAX_ID)->update(['status' => 0]);
        }
    }
}
