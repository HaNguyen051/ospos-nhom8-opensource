<?php

namespace Tests\Models;

use App\Models\Dinner_table;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Config\Database;
use Tests\Support\DatabaseBootstrapTrait;
use Tests\Support\DinnerTableFixtureTrait;

/**
 * @internal
 */
final class Dinner_tableTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use DatabaseBootstrapTrait;
    use DinnerTableFixtureTrait;

    protected $migrate     = true;
    protected $migrateOnce = true;
    protected $seedOnce    = true;
    protected $refresh     = false;
    protected $namespace;
    private Dinner_table $dinnerTable;

    protected function setUp(): void
    {
        $this->resetDatabaseOnce();

        parent::setUp();

        $this->dinnerTable = model(Dinner_table::class);
    }

    protected function tearDown(): void
    {
        parent::tearDown();
    }

    public function testExistsAcceptsExistingTable(): void
    {
        $this->assertTrue($this->dinnerTable->exists(1));
        $this->assertTrue($this->dinnerTable->exists(2));
    }

    public function testSaveValueAcceptsNewAndUpdatedTable(): void
    {
        $saved = $this->dinnerTable->save_value(['name' => 'Bàn Test 99'], NEW_ENTRY);
        $this->assertTrue($saved);
        $insertedId = (int) Database::connect()->insertID();
        $this->assertSame('Bàn Test 99', $this->dinnerTable->get_name((string) $insertedId));

        $updated = $this->dinnerTable->save_value(['name' => 'Bàn Test Đổi Tên'], $insertedId);
        $this->assertTrue($updated);
        $this->assertSame('Bàn Test Đổi Tên', $this->dinnerTable->get_name((string) $insertedId));
    }

    public function testUpdatePositionAcceptsValidCoordinates(): void
    {
        $tableId = $this->dinnerTable->saveTable([
            'name'  => 'Bàn Vị Trí',
            'zone'  => 'Tầng 1',
            'seats' => 4,
            'shape' => 'square',
            'x_pos' => 100,
            'y_pos' => 100,
        ]);

        $this->assertIsInt($tableId);
        $this->assertTrue($this->dinnerTable->updatePosition($tableId, 250, 320));

        $details = $this->dinnerTable->getTableDetails($tableId);
        $this->assertNotNull($details);
        $this->assertSame(250, (int) $details['x_pos']);
        $this->assertSame(320, (int) $details['y_pos']);
    }

    public function testChangeStatusTogglesBetweenEmptyAndOccupied(): void
    {
        $tableId = $this->dinnerTable->saveTable([
            'name'  => 'Bàn Trạng Thái',
            'zone'  => 'Tầng 1',
            'seats' => 4,
            'shape' => 'square',
        ]);

        $this->assertIsInt($tableId);

        $this->dinnerTable->changeStatus($tableId, 1);
        $this->assertTrue($this->dinnerTable->is_occupied($tableId));

        $this->dinnerTable->changeStatus($tableId, 0);
        $this->assertFalse($this->dinnerTable->is_occupied($tableId));
    }

    public function testGetZonesReturnsList(): void
    {
        $this->dinnerTable->saveTable([
            'name'  => 'Bàn Khu Vực A',
            'zone'  => 'Khu VIP',
            'seats' => 6,
            'shape' => 'circle',
        ]);

        $zones = $this->dinnerTable->getZones();
        $this->assertIsArray($zones);
        $this->assertContains('Khu VIP', $zones);
    }

    public function testGetActiveTablesWithSalesReturnsTablesAndStats(): void
    {
        $result = $this->dinnerTable->getActiveTablesWithSales('all');

        $this->assertIsArray($result);
        $this->assertArrayHasKey('tables', $result);
        $this->assertArrayHasKey('stats', $result);
        $this->assertArrayHasKey('total', $result['stats']);
        $this->assertArrayHasKey('occupied', $result['stats']);
        $this->assertArrayHasKey('empty', $result['stats']);
        $this->assertArrayHasKey('occupancy_rate', $result['stats']);
    }

    public function testAutoArrangePositionsArrangesTables(): void
    {
        $this->assertTrue($this->dinnerTable->autoArrangePositions('all'));
    }

    public function testIsAvailableAcceptsFreeTable(): void
    {
        $tableId = $this->createDinnerTable();

        $this->assertTrue($this->dinnerTable->isAvailable($tableId));
    }

    public function testIsAvailableRejectsOccupiedTable(): void
    {
        $tableId = $this->createDinnerTable(occupied: true);

        $this->assertFalse($this->dinnerTable->isAvailable($tableId));
    }

    public function testIsAvailableRejectsDeletedTable(): void
    {
        $tableId = $this->createDinnerTable(deleted: true);

        $this->assertFalse($this->dinnerTable->isAvailable($tableId));
    }

    public function testIsAvailableRejectsUnknownTable(): void
    {
        $this->assertFalse($this->dinnerTable->isAvailable(999999));
    }

    public function testIsAvailableAcceptsSharedTakeAwayTableEvenWhenFlaggedOccupied(): void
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
