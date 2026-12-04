<?php

namespace Tests\Database\Seeds;

use App\Database\Seeds\CafeDemoSeeder;
use App\Models\Employee;
use App\Models\Item;
use App\Models\Module;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Config\Database;
use Config\OSPOS;
use Tests\Support\DatabaseBootstrapTrait;

class CafeDemoSeederTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use DatabaseBootstrapTrait;

    protected $migrate     = true;
    protected $migrateOnce = true;
    protected $seedOnce    = true;
    protected $refresh     = false;
    protected $namespace   = null;

    private array $originalConfig = [];

    protected function setUp(): void
    {
        $this->resetDatabaseOnce();

        parent::setUp();

        $this->originalConfig = Database::connect()->table('app_config')->get()->getResultArray();
    }

    protected function tearDown(): void
    {
        $appConfig = Database::connect()->table('app_config');
        $appConfig->truncate();
        $appConfig->insertBatch($this->originalConfig);
        config(OSPOS::class)->update_settings();

        parent::tearDown();
    }

    private function runSeeder(): void
    {
        Database::seeder()->call(CafeDemoSeeder::class);
    }

    private function countRows(string $table, array $where): int
    {
        return Database::connect()->table($table)->where($where)->countAllResults();
    }

    private function getPersonId(string $username): int
    {
        return (int) Database::connect()->table('employees')
            ->where('username', $username)
            ->get()
            ->getRow()
            ->person_id;
    }

    public function testRun_AppliesCafeSettings(): void
    {
        $this->runSeeder();

        $settings = config(OSPOS::class)->settings;
        $this->assertSame('vi', $settings['language_code']);
        $this->assertSame('vi_VN', $settings['number_locale']);
        $this->assertSame('VND', $settings['currency_code']);
        $this->assertSame('0', (string) $settings['currency_decimals']);
        $this->assertSame('Asia/Ho_Chi_Minh', $settings['timezone']);
        $this->assertSame('1', (string) $settings['dinner_table_enable']);
    }

    public function testRun_CreatesTablesAndMenu(): void
    {
        $this->runSeeder();

        for ($number = 1; $number <= CafeDemoSeeder::TABLE_COUNT; $number++) {
            $this->assertSame(1, $this->countRows('dinner_tables', ['name' => "Bàn $number", 'deleted' => 0]));
        }

        foreach (CafeDemoSeeder::MENU as $category => $menuItems) {
            foreach ($menuItems as $name => $price) {
                $row = Database::connect()->table('items')->where(['name' => $name, 'deleted' => 0])->get()->getRow();

                $this->assertNotNull($row, "Missing menu item {$name}");
                $this->assertSame($category, $row->category);
                $this->assertEquals($price, $row->unit_price);
                $this->assertEquals(HAS_NO_STOCK, $row->stock_type);
            }
        }
    }

    public function testRun_MenuItemsAppearInItemsList(): void
    {
        $this->runSeeder();

        $filters = [
            'start_date'        => '2010-01-01',
            'end_date'          => date('Y-m-d', strtotime('+1 day')),
            'stock_location_id' => 1,
            'empty_upc'         => false,
            'low_inventory'     => false,
            'is_serialized'     => false,
            'no_description'    => false,
            'search_custom'     => false,
            'is_deleted'        => false,
            'temporary'         => false,
            'definition_ids'    => [],
        ];

        foreach (CafeDemoSeeder::MENU as $menuItems) {
            foreach (array_keys($menuItems) as $name) {
                $this->assertSame(1, model(Item::class)->get_found_rows($name, $filters), "{$name} is missing from the Items list");
            }
        }
    }

    public function testRun_AcceptsRepeatedRunsWithoutDuplicates(): void
    {
        $this->runSeeder();
        $this->runSeeder();

        $this->assertSame(1, $this->countRows('dinner_tables', ['name' => 'Bàn 1']));
        $this->assertSame(1, $this->countRows('items', ['name' => 'Cà phê đen', 'deleted' => 0]));
        $this->assertSame(1, $this->countRows('employees', ['username' => CafeDemoSeeder::CASHIER_USERNAME]));
        $this->assertSame(1, $this->countRows('employees', ['username' => CafeDemoSeeder::MANAGER_USERNAME]));
    }

    public function testRun_KeepsOccupiedTableStatus(): void
    {
        $this->runSeeder();
        Database::connect()->table('dinner_tables')->where('name', 'Bàn 2')->update(['status' => 1]);

        $this->runSeeder();

        $row = Database::connect()->table('dinner_tables')->where('name', 'Bàn 2')->get()->getRow();
        $this->assertSame(1, (int) $row->status);
    }

    public function testRun_KeepsCustomCompanyName(): void
    {
        Database::connect()->table('app_config')->where('key', 'company')->update(['value' => 'Quán Nhà Mình']);
        config(OSPOS::class)->update_settings();

        $this->runSeeder();

        $this->assertSame('Quán Nhà Mình', config(OSPOS::class)->settings['company']);
    }

    public function testRun_CashierSeesOnlySalesModuleAndCanReopenTables(): void
    {
        $this->runSeeder();
        $cashierId = $this->getPersonId(CafeDemoSeeder::CASHIER_USERNAME);
        $employee = model(Employee::class);

        $homeModules = array_column(model(Module::class)->get_allowed_home_modules($cashierId)->getResultArray(), 'module_id');

        $this->assertSame(['sales'], $homeModules);
        $this->assertTrue($employee->has_grant('reports_sales', $cashierId));
        $this->assertTrue($employee->has_module_grant('sales', $cashierId));
        $this->assertTrue($employee->has_module_grant('home', $cashierId));
        $this->assertFalse($employee->has_module_grant('reports', $cashierId));
        $this->assertTrue($employee->check_password(CafeDemoSeeder::CASHIER_USERNAME, CafeDemoSeeder::DEFAULT_PASSWORD));
    }

    public function testRun_ManagerSeesCafeModulesOnly(): void
    {
        $this->runSeeder();
        $managerId = $this->getPersonId(CafeDemoSeeder::MANAGER_USERNAME);

        $homeModules = array_column(model(Module::class)->get_allowed_home_modules($managerId)->getResultArray(), 'module_id');
        sort($homeModules);

        $this->assertSame(['cashups', 'expenses', 'items', 'reports', 'sales'], $homeModules);
        $this->assertFalse(model(Employee::class)->has_module_grant('config', $managerId));
    }

    public function testRun_RestoresGrantsOfExistingAccount(): void
    {
        $this->runSeeder();
        $cashierId = $this->getPersonId(CafeDemoSeeder::CASHIER_USERNAME);
        Database::connect()->table('grants')->delete(['person_id' => $cashierId]);

        $this->runSeeder();

        $this->assertTrue(model(Employee::class)->has_grant('sales', $cashierId));
        $this->assertSame(count(CafeDemoSeeder::CASHIER_GRANTS), $this->countRows('grants', ['person_id' => $cashierId]));
    }
}
