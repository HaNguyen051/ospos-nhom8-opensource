<?php

namespace Tests\Controllers;

use App\Models\Dinner_table;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\DatabaseBootstrapTrait;
use Tests\Support\EmployeeFixtureTrait;
use Tests\Support\OsposConfigFixtureTrait;

/**
 * @internal
 */
final class TablesControllerTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use DatabaseBootstrapTrait;
    use FeatureTestTrait;
    use EmployeeFixtureTrait;
    use OsposConfigFixtureTrait;

    protected $migrate     = true;
    protected $migrateOnce = true;
    protected $seedOnce    = true;
    protected $refresh     = false;
    protected $namespace;
    private int $employeeId;

    protected function setUp(): void
    {
        $this->resetDatabaseOnce();

        parent::setUp();

        $this->injectOsposSettings([
            'company'             => 'OSPOS Cafe',
            'dateformat'          => 'Y-m-d',
            'timeformat'          => 'H:i:s',
            'number_locale'       => 'vi_VN',
            'currency_decimals'   => 0,
            'thousands_separator' => '.',
            'dinner_table_enable'        => 1,
            'theme'                      => 'flatly',
            'notify_horizontal_position' => 'right',
            'notify_vertical_position'   => 'bottom',
        ]);

        $this->employeeId = $this->createEmployee(
            first_name: 'Waiter',
            last_name: 'Coffee',
            email: 'waiter.' . uniqid() . '@test.com',
            username: 'waiter_' . uniqid(),
            grants: [
                ['permission_id' => 'tables', 'menu_group' => 'home'],
                ['permission_id' => 'sales', 'menu_group' => 'home'],
            ],
        );

        $this->withSession(['person_id' => $this->employeeId]);
    }

    protected function tearDown(): void
    {
        parent::tearDown();
    }

    public function testIndexRendersFloorPlanView(): void
    {
        $result = $this->withSession(['person_id' => $this->employeeId, 'menu_group' => 'home'])->get('tables');

        $result->assertStatus(200);
        $result->assertSee(lang('Tables.tables'));
    }

    public function testGetTablesJsonReturnsActiveTablesAndStats(): void
    {
        $result = $this->withSession(['person_id' => $this->employeeId])->get('tables/tables-json');

        $result->assertStatus(200);
        $json = json_decode($result->getJSON(), true);
        $this->assertTrue($json['success']);
        $this->assertArrayHasKey('tables', $json);
        $this->assertArrayHasKey('stats', $json);
    }

    public function testPostSavePositionAcceptsValidPositions(): void
    {
        $dinnerTable = model(Dinner_table::class);
        $tableId     = $dinnerTable->saveTable([
            'name'  => 'Bàn Test Kéo Thả',
            'zone'  => 'Tầng 1',
            'seats' => 4,
            'shape' => 'square',
            'x_pos' => 50,
            'y_pos' => 50,
        ]);

        $result = $this->withSession(['person_id' => $this->employeeId])->post('tables/save-position', [
            'table_id' => $tableId,
            'x_pos'    => 180,
            'y_pos'    => 240,
        ]);

        $result->assertStatus(200);
        $json = json_decode($result->getJSON(), true);
        $this->assertTrue($json['success']);

        $updated = $dinnerTable->getTableDetails($tableId);
        $this->assertSame(180, (int) $updated['x_pos']);
        $this->assertSame(240, (int) $updated['y_pos']);
    }

    public function testPostSaveTableAcceptsValidTableData(): void
    {
        $result = $this->withSession(['person_id' => $this->employeeId])->post('tables/save-table', [
            'name'  => 'Bàn Mới Tạo',
            'zone'  => 'Tầng 2',
            'seats' => 6,
            'shape' => 'rectangle',
        ]);

        $result->assertStatus(200);
        $json = json_decode($result->getJSON(), true);
        $this->assertTrue($json['success']);
        $this->assertGreaterThan(0, $json['table_id']);
    }

    public function testPostSaveTableRejectsEmptyName(): void
    {
        $result = $this->withSession(['person_id' => $this->employeeId])->post('tables/save-table', [
            'name'  => '',
            'zone'  => 'Tầng 1',
            'seats' => 4,
            'shape' => 'square',
        ]);

        $result->assertStatus(422);
        $json = json_decode($result->getJSON(), true);
        $this->assertFalse($json['success']);
    }

    public function testPostChangeStatusUpdatesStatus(): void
    {
        $dinnerTable = model(Dinner_table::class);
        $tableId     = $dinnerTable->saveTable([
            'name'  => 'Bàn Đổi Khách',
            'zone'  => 'Tầng 1',
            'seats' => 4,
            'shape' => 'square',
        ]);

        $result = $this->withSession(['person_id' => $this->employeeId])->post('tables/change-status', [
            'table_id' => $tableId,
            'status'   => 1,
        ]);

        $result->assertStatus(200);
        $this->assertTrue($dinnerTable->is_occupied($tableId));
    }

    public function testPostReleaseReleasesTable(): void
    {
        $dinnerTable = model(Dinner_table::class);
        $tableId     = $dinnerTable->saveTable([
            'name'  => 'Bàn Trả',
            'zone'  => 'Tầng 1',
            'seats' => 4,
            'shape' => 'square',
        ]);
        $dinnerTable->occupy($tableId);

        $result = $this->withSession(['person_id' => $this->employeeId])->post("tables/release/{$tableId}");

        $result->assertStatus(200);
        $this->assertFalse($dinnerTable->is_occupied($tableId));
    }

    public function testGetSelectSetsTableAndRedirects(): void
    {
        $dinnerTable = model(Dinner_table::class);
        $tableId     = $dinnerTable->saveTable([
            'name'  => 'Bàn Chọn',
            'zone'  => 'Tầng 1',
            'seats' => 4,
            'shape' => 'square',
        ]);

        $result = $this->withSession(['person_id' => $this->employeeId])->get("tables/select/{$tableId}");

        $result->assertStatus(302);
        $result->assertRedirectTo('sales');
    }

    public function testGetDetailsReturnsTableDetails(): void
    {
        $dinnerTable = model(Dinner_table::class);
        $tableId     = $dinnerTable->saveTable([
            'name'  => 'Bàn Chi Tiết',
            'zone'  => 'Tầng 1',
            'seats' => 4,
            'shape' => 'square',
        ]);

        $result = $this->withSession(['person_id' => $this->employeeId])->get("tables/details/{$tableId}");

        $result->assertStatus(200);
        $json = json_decode($result->getJSON(), true);
        $this->assertTrue($json['success']);
        $this->assertSame('Bàn Chi Tiết', $json['table']['name']);
    }

    public function testPostDeleteTableSoftDeletesTable(): void
    {
        $dinnerTable = model(Dinner_table::class);
        $tableId     = $dinnerTable->saveTable([
            'name'  => 'Bàn Sẽ Xóa',
            'zone'  => 'Tầng 1',
            'seats' => 4,
            'shape' => 'square',
        ]);

        $result = $this->withSession(['person_id' => $this->employeeId])->post("tables/delete-table/{$tableId}");

        $result->assertStatus(200);
        $this->assertNull($dinnerTable->getTableDetails($tableId));
    }
}
