<?php

namespace App\Database\Seeds;

use App\Models\Appconfig;
use App\Models\Employee;
use App\Models\Inventory;
use App\Models\Item;
use App\Models\Item_quantity;
use CodeIgniter\Database\Seeder;
use Config\OSPOS;
use RuntimeException;

/**
 * Turns a fresh OSPOS install into a ready-to-use cafe: Vietnamese locale and VND prices,
 * dinner tables, a drinks menu and two role-based accounts (cashier, manager).
 *
 * Safe to run more than once: existing tables, menu items and accounts are updated in place,
 * nothing is deleted.
 *
 * Usage: php spark db:seed CafeDemoSeeder
 */
class CafeDemoSeeder extends Seeder
{
    public const CASHIER_USERNAME       = 'thungan';
    public const MANAGER_USERNAME       = 'quanly';
    public const DEFAULT_PASSWORD       = 'pointofsale';
    public const COMPANY_NAME           = 'Quán Cà Phê Demo';
    public const TABLE_COUNT            = 10;
    private const OSPOS_DEFAULT_COMPANY = 'Open Source Point of Sale';

    /**
     * Category => [item name => selling price in VND]
     */
    public const MENU = [
        'Cà phê' => [
            'Cà phê đen'  => 25000,
            'Cà phê sữa'  => 29000,
            'Bạc xỉu'     => 32000,
            'Cà phê muối' => 35000,
        ],
        'Trà' => [
            'Trà đào cam sả'    => 39000,
            'Trà vải'           => 39000,
            'Trà sữa trân châu' => 35000,
        ],
        'Sinh tố - Nước ép' => [
            'Sinh tố bơ'      => 45000,
            'Nước ép cam'     => 40000,
            'Nước ép dưa hấu' => 35000,
        ],
        'Đồ ăn nhẹ' => [
            'Bánh croissant'  => 30000,
            'Bánh mì que'     => 15000,
            'Hạt hướng dương' => 20000,
        ],
        'Khác' => [
            'Nước suối' => 10000,
            'Sữa chua'  => 20000,
        ],
    ];

    /**
     * The cashier only sees the Sales module. reports_sales is required by OSPOS to reopen
     * (unsuspend) and merge table orders; it does not add the Reports module to the menu.
     */
    public const CASHIER_GRANTS = [
        ['permission_id' => 'home', 'menu_group' => 'office'],
        ['permission_id' => 'sales', 'menu_group' => 'home'],
        ['permission_id' => 'sales_stock', 'menu_group' => 'home'],
        ['permission_id' => 'reports_sales', 'menu_group' => 'home'],
    ];

    public const MANAGER_GRANTS = [
        ['permission_id' => 'home', 'menu_group' => 'office'],
        ['permission_id' => 'sales', 'menu_group' => 'home'],
        ['permission_id' => 'sales_stock', 'menu_group' => 'home'],
        ['permission_id' => 'sales_change_price', 'menu_group' => '--'],
        ['permission_id' => 'sales_delete', 'menu_group' => '--'],
        ['permission_id' => 'items', 'menu_group' => 'home'],
        ['permission_id' => 'items_stock', 'menu_group' => 'home'],
        ['permission_id' => 'reports', 'menu_group' => 'home'],
        ['permission_id' => 'reports_sales', 'menu_group' => 'home'],
        ['permission_id' => 'reports_items', 'menu_group' => 'home'],
        ['permission_id' => 'reports_categories', 'menu_group' => 'home'],
        ['permission_id' => 'reports_payments', 'menu_group' => 'home'],
        ['permission_id' => 'reports_discounts', 'menu_group' => 'home'],
        ['permission_id' => 'reports_employees', 'menu_group' => 'home'],
        ['permission_id' => 'expenses', 'menu_group' => 'home'],
        ['permission_id' => 'cashups', 'menu_group' => 'home'],
    ];

    public function run(): void
    {
        $this->seedSettings();
        $this->seedTables();
        $this->seedEmployee(self::CASHIER_USERNAME, 'Thu ngân', self::CASHIER_GRANTS);
        $managerId = $this->seedEmployee(self::MANAGER_USERNAME, 'Quản lý', self::MANAGER_GRANTS);
        $this->seedMenu($managerId);

        config(OSPOS::class)->update_settings();
    }

    private function seedSettings(): void
    {
        $appconfig = model(Appconfig::class);

        $settings = [
            'language_code'       => 'vi',
            'language'            => 'vietnamese',
            'number_locale'       => 'vi_VN',
            'currency_code'       => 'VND',
            'currency_symbol'     => 'đ',
            'currency_decimals'   => '0',
            'cash_decimals'       => '0',
            'tax_decimals'        => '0',
            'quantity_decimals'   => '0',
            'thousands_separator' => '1',
            'timezone'            => 'Asia/Ho_Chi_Minh',
            'dateformat'          => 'd/m/Y',
            'timeformat'          => 'H:i:s',
            'tax_included'        => '0',
            'default_tax_rate'    => '0',
            'default_tax_1_rate'  => '',
            'default_tax_2_rate'  => '',
            'dinner_table_enable' => '1',
        ];

        if ($appconfig->get_value('company', self::OSPOS_DEFAULT_COMPANY) === self::OSPOS_DEFAULT_COMPANY) {
            $settings['company'] = self::COMPANY_NAME;
        }

        if (! $appconfig->batch_save($settings)) {
            throw new RuntimeException('CafeDemoSeeder: unable to save the cafe settings.');
        }
    }

    private function seedTables(): void
    {
        $tables = $this->db->table('dinner_tables');

        for ($number = 1; $number <= self::TABLE_COUNT; $number++) {
            $name     = "Bàn {$number}";
            $existing = $tables->where('name', $name)->orderBy('deleted', 'asc')->get()->getRow();

            if ($existing === null) {
                $tables->insert(['name' => $name, 'status' => 0, 'deleted' => 0]);
            } elseif ((int) $existing->deleted === 1) {
                $tables->where('dinner_table_id', $existing->dinner_table_id)->update(['deleted' => 0, 'status' => 0]);
            }
        }
    }

    private function seedMenu(int $employeeId): void
    {
        $item = model(Item::class);

        foreach (self::MENU as $category => $menuItems) {
            foreach ($menuItems as $name => $price) {
                $existing = $this->db->table('items')
                    ->where('name', $name)
                    ->where('deleted', 0)
                    ->get()
                    ->getRow();

                $itemData = [
                    'name'       => $name,
                    'category'   => $category,
                    'unit_price' => $price,
                    'cost_price' => round($price * 0.4, -3),
                ];

                if ($existing !== null) {
                    $item->save_value($itemData, (int) $existing->item_id);
                    $this->seedStockRows((int) $existing->item_id, $employeeId);

                    continue;
                }

                $itemData += [
                    'description'           => '',
                    'item_number'           => null,
                    'reorder_level'         => 0,
                    'receiving_quantity'    => 1,
                    'allow_alt_description' => 0,
                    'is_serialized'         => 0,
                    'stock_type'            => HAS_NO_STOCK,
                    'item_type'             => ITEM,
                    'deleted'               => 0,
                ];

                if (! $item->save_value($itemData)) {
                    throw new RuntimeException("CafeDemoSeeder: unable to create menu item {$name}.");
                }

                $this->seedStockRows((int) $itemData['item_id'], $employeeId);
            }
        }
    }

    /**
     * The Items list only shows items that have a quantity row per stock location and an inventory
     * entry, which Items::postSave() creates for items added through the UI.
     */
    private function seedStockRows(int $itemId, int $employeeId): void
    {
        $itemQuantity = model(Item_quantity::class);
        $inventory    = model(Inventory::class);

        foreach ($this->db->table('stock_locations')->where('deleted', 0)->get()->getResultArray() as $location) {
            $locationId = (int) $location['location_id'];

            if ($itemQuantity->exists($itemId, $locationId)) {
                continue;
            }

            $itemQuantity->save_value(['item_id' => $itemId, 'location_id' => $locationId, 'quantity' => 0], $itemId, $locationId);
            $inventory->insert([
                'trans_date'      => date('Y-m-d H:i:s'),
                'trans_items'     => $itemId,
                'trans_user'      => $employeeId,
                'trans_location'  => $locationId,
                'trans_comment'   => lang('Items.manually_editing_of_quantity'),
                'trans_inventory' => 0,
            ], false);
        }
    }

    private function seedEmployee(string $username, string $firstName, array $grants): int
    {
        $existing = $this->db->table('employees')->where('username', $username)->get()->getRow();

        if ($existing !== null) {
            $personId = (int) $existing->person_id;

            $this->db->transStart();
            $this->db->table('employees')->where('person_id', $personId)->update(['deleted' => 0]);
            $this->db->table('grants')->delete(['person_id' => $personId]);

            foreach ($grants as $grant) {
                $this->db->table('grants')->insert($grant + ['person_id' => $personId]);
            }

            $this->db->transComplete();

            if (! $this->db->transStatus()) {
                throw new RuntimeException("CafeDemoSeeder: unable to update the permissions of {$username}.");
            }

            return $personId;
        }

        $personData = [
            'first_name'   => $firstName,
            'last_name'    => 'Demo',
            'gender'       => null,
            'phone_number' => '',
            'email'        => "{$username}@cafe.local",
            'address_1'    => '',
            'address_2'    => '',
            'city'         => '',
            'state'        => '',
            'zip'          => '',
            'country'      => '',
            'comments'     => '',
        ];

        $employeeData = [
            'username'      => $username,
            'password'      => password_hash(self::DEFAULT_PASSWORD, PASSWORD_DEFAULT),
            'hash_version'  => 2,
            'language_code' => 'vi',
            'language'      => 'vietnamese',
        ];

        if (! model(Employee::class)->save_employee($personData, $employeeData, $grants, NEW_ENTRY)) {
            throw new RuntimeException("CafeDemoSeeder: unable to create the {$username} account (is DISALLOW_GRANT_CHANGE set?).");
        }

        return (int) $personData['person_id'];
    }
}
