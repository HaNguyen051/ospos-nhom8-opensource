<?php

namespace App\Controllers;

use App\Libraries\Sale_lib;
use App\Models\Dinner_table;
use App\Models\Sale;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

class Tables extends Secure_Controller
{
    private Dinner_table $dinnerTable;
    private Sale $sale;
    private Sale_lib $saleLib;

    public function __construct()
    {
        parent::__construct('tables');

        $this->dinnerTable = model(Dinner_table::class);
        $this->sale        = model(Sale::class);
        $this->saleLib     = new Sale_lib();
    }

    public function getIndex(): string
    {
        $selectedZone = trim((string) ($this->request->getGet('zone') ?? 'all'));
        if ($selectedZone === '') {
            $selectedZone = 'all';
        }
        $zones      = $this->dinnerTable->getZones();
        $tablesData = $this->dinnerTable->getActiveTablesWithSales($selectedZone);

        $data = [
            'controller_name' => 'tables',
            'selected_zone'   => $selectedZone,
            'zones'           => $zones,
            'tables'          => $tablesData['tables'],
            'stats'           => $tablesData['stats'],
        ];

        return view('tables/manage', $data);
    }

    public function getTablesJson(): ResponseInterface
    {
        $selectedZone = trim((string) ($this->request->getGet('zone') ?? 'all'));
        if ($selectedZone === '') {
            $selectedZone = 'all';
        }
        $tablesData = $this->dinnerTable->getActiveTablesWithSales($selectedZone);

        return $this->response->setJSON([
            'success' => true,
            'tables'  => $tablesData['tables'],
            'stats'   => $tablesData['stats'],
        ]);
    }

    public function postSavePosition(): ResponseInterface
    {
        $singleTableId = $this->request->getPost('table_id', FILTER_SANITIZE_NUMBER_INT);
        $singleX       = $this->request->getPost('x_pos', FILTER_SANITIZE_NUMBER_INT);
        $singleY       = $this->request->getPost('y_pos', FILTER_SANITIZE_NUMBER_INT);

        if ($singleTableId !== null && $singleX !== null && $singleY !== null) {
            $this->dinnerTable->updatePosition((int) $singleTableId, (int) $singleX, (int) $singleY);

            return $this->response->setJSON([
                'success' => true,
                'message' => lang('Tables.position_saved'),
            ]);
        }

        $positions = $this->request->getPost('positions');
        if (is_array($positions)) {
            foreach ($positions as $pos) {
                if (isset($pos['id'], $pos['x'], $pos['y'])) {
                    $this->dinnerTable->updatePosition((int) $pos['id'], (int) $pos['x'], (int) $pos['y']);
                }
            }

            return $this->response->setJSON([
                'success' => true,
                'message' => lang('Tables.position_saved'),
            ]);
        }

        $rawJson = $this->request->getJSON(true);
        if (is_array($rawJson) && isset($rawJson['positions']) && is_array($rawJson['positions'])) {
            foreach ($rawJson['positions'] as $pos) {
                if (isset($pos['id'], $pos['x'], $pos['y'])) {
                    $this->dinnerTable->updatePosition((int) $pos['id'], (int) $pos['x'], (int) $pos['y']);
                }
            }

            return $this->response->setJSON([
                'success' => true,
                'message' => lang('Tables.position_saved'),
            ]);
        }

        return $this->response->setStatusCode(400)->setJSON([
            'success' => false,
            'message' => lang('Tables.error_saving'),
        ]);
    }

    public function postSaveTable(): ResponseInterface
    {
        $dinnerTableId = (int) ($this->request->getPost('dinner_table_id', FILTER_SANITIZE_NUMBER_INT) ?? NEW_ENTRY);
        $name          = strip_tags(trim((string) $this->request->getPost('name')));
        $zone          = strip_tags(trim((string) $this->request->getPost('zone')));
        $seats         = (int) ($this->request->getPost('seats', FILTER_SANITIZE_NUMBER_INT) ?? 4);
        $shape         = strip_tags(trim((string) $this->request->getPost('shape')));
        $xPos          = $this->request->getPost('x_pos', FILTER_SANITIZE_NUMBER_INT);
        $yPos          = $this->request->getPost('y_pos', FILTER_SANITIZE_NUMBER_INT);

        if ($name === '') {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => lang('Config.dinner_table_required'),
            ]);
        }

        $tableData = [
            'name'  => $name,
            'zone'  => $zone !== '' ? $zone : 'Tầng 1',
            'seats' => $seats > 0 ? $seats : 4,
            'shape' => in_array($shape, ['square', 'circle', 'rectangle'], true) ? $shape : 'square',
        ];

        if ($xPos !== null) {
            $tableData['x_pos'] = (int) $xPos;
        }
        if ($yPos !== null) {
            $tableData['y_pos'] = (int) $yPos;
        }

        $savedId = $this->dinnerTable->saveTable($tableData, $dinnerTableId);

        if ($savedId !== false) {
            return $this->response->setJSON([
                'success'  => true,
                'message'  => lang('Tables.save_success'),
                'table_id' => $savedId,
            ]);
        }

        return $this->response->setStatusCode(500)->setJSON([
            'success' => false,
            'message' => lang('Tables.error_saving'),
        ]);
    }

    public function postDeleteTable(int $dinnerTableId): ResponseInterface
    {
        if ($dinnerTableId <= 2) {
            return $this->response->setStatusCode(400)->setJSON([
                'success' => false,
                'message' => 'Cannot delete system default tables.',
            ]);
        }

        $this->dinnerTable->delete($dinnerTableId);

        return $this->response->setJSON([
            'success' => true,
            'message' => lang('Common.successful_deleted'),
        ]);
    }

    public function postChangeStatus(): ResponseInterface
    {
        $tableId = (int) $this->request->getPost('table_id', FILTER_SANITIZE_NUMBER_INT);
        $status  = (int) $this->request->getPost('status', FILTER_SANITIZE_NUMBER_INT);

        if ($tableId <= 2) {
            return $this->response->setStatusCode(400)->setJSON([
                'success' => false,
                'message' => 'Invalid table.',
            ]);
        }

        $this->dinnerTable->changeStatus($tableId, $status);

        return $this->response->setJSON([
            'success' => true,
            'status'  => $status,
        ]);
    }

    public function postRelease(int $dinnerTableId): ResponseInterface
    {
        $this->dinnerTable->release($dinnerTableId);

        return $this->response->setJSON([
            'success' => true,
            'message' => lang('Tables.clean'),
        ]);
    }

    public function getSelect(int $dinnerTableId): RedirectResponse
    {
        if ($dinnerTableId > 0) {
            $this->saleLib->set_dinner_table($dinnerTableId);

            $suspendedSale = $this->dinnerTable->getActiveSuspendedSale($dinnerTableId);
            if ($suspendedSale !== null && isset($suspendedSale['sale_id'])) {
                $this->saleLib->clear_all();
                $this->saleLib->copy_entire_sale((int) $suspendedSale['sale_id']);
            }
        }

        return redirect()->to('sales');
    }

    public function getDetails(int $dinnerTableId): ResponseInterface
    {
        $details = $this->dinnerTable->getTableDetails($dinnerTableId);

        if ($details === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'success' => false,
                'message' => 'Table not found',
            ]);
        }

        return $this->response->setJSON([
            'success' => true,
            'table'   => $details,
        ]);
    }

    public function postAutoArrange(): ResponseInterface
    {
        $zone = strip_tags(trim((string) $this->request->getPost('zone')));
        $this->dinnerTable->autoArrangePositions($zone);

        return $this->response->setJSON([
            'success' => true,
            'message' => lang('Tables.position_saved'),
        ]);
    }
}
