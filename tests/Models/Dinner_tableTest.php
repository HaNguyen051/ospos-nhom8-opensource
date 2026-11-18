<?php

namespace Tests\Models;

use App\Models\Dinner_table;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Tests\Support\DatabaseBootstrapTrait;

class Dinner_tableTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use DatabaseBootstrapTrait;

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

    protected function tearDown(): void
    {
        parent::tearDown();
    }

    public function testExists_AcceptsExistingTable(): void
    {
        $this->assertTrue($this->dinnerTable->exists(1));
        $this->assertTrue($this->dinnerTable->exists(2));
    }

    public function testSaveValue_AcceptsNewAndUpdatedTable(): void
    {
        $newId = 99;
        $saved = $this->dinnerTable->save_value(['name' => 'Bàn Test 99'], $newId);
        $this->assertTrue($saved);
        $this->assertSame('Bàn Test 99', $this->dinnerTable->get_name((string) $newId));

        $updated = $this->dinnerTable->save_value(['name' => 'Bàn Test Đổi Tên'], $newId);
        $this->assertTrue($updated);
        $this->assertSame('Bàn Test Đổi Tên', $this->dinnerTable->get_name((string) $newId));
    }

    public function testUpdatePosition_AcceptsValidCoordinates(): void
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

    public function testChangeStatus_TogglesBetweenEmptyAndOccupied(): void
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

    public function testGetZones_ReturnsList(): void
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

    public function testGetActiveTablesWithSales_ReturnsTablesAndStats(): void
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

    public function testAutoArrangePositions_ArrangesTables(): void
    {
        $this->assertTrue($this->dinnerTable->autoArrangePositions('all'));
    }
}
