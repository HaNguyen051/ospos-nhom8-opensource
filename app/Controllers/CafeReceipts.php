<?php

namespace App\Controllers;

use App\Models\Employee;
use App\Services\CafeReceiptService;
use CodeIgniter\HTTP\ResponseInterface;
use DomainException;
use Throwable;

final class CafeReceipts extends Secure_Controller
{
    public function __construct()
    {
        parent::__construct('sales');
    }

    private function runStaff(string $method, callable $action): ResponseInterface
    {
        $this->response->setHeader('Cache-Control', 'private, no-store');
        if (strtoupper($this->request->getMethod()) !== $method) {
            return $this->response->setStatusCode(405)->setBody('Phương thức không hợp lệ.');
        }
        $actor = (int) session()->get('person_id');
        if ($actor < 1 || ! model(Employee::class)->has_grant('reports_sales', $actor)) {
            return $this->response->setStatusCode(403)->setBody('Bạn không có quyền quản lý phiếu.');
        }
        helper(['url', 'form']);

        try {
            return $action(new CafeReceiptService(), $actor);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(409)->setBody(esc($e->getMessage()));
        } catch (Throwable $e) {
            log_message('error', 'CafeReceipts: {type}', ['type' => $e::class]);

            return $this->response->setStatusCode(503)->setBody('Không thể mở phiếu. Kiểm tra khóa ký và hai bảng dữ liệu.');
        }
    }

    public function ledger(): ResponseInterface
    {
        return $this->runStaff('GET', function (CafeReceiptService $service) {
            $query = $this->request->getGet('q');
            $query = is_string($query) ? trim($query) : '';

            return $this->response->setBody(view('cafe_receipts/index', [
                'receipts' => $service->search($query),
                'query'    => $query,
            ]));
        });
    }

    public function issue(int $saleId): ResponseInterface
    {
        return $this->runStaff('POST', function (CafeReceiptService $service, int $actor) use ($saleId) {
            $ref   = (string) $this->request->getPost('receipt_ref');
            $token = $service->issue($saleId, $actor, $ref);

            return redirect()->to(site_url('cafe-receipts/view/' . $token));
        });
    }

    public function detail(string $token): ResponseInterface
    {
        return $this->page($token, false);
    }

    public function printCopy(string $token): ResponseInterface
    {
        return $this->page($token, true);
    }

    private function page(string $token, bool $printing): ResponseInterface
    {
        return $this->runStaff('GET', function (CafeReceiptService $service) use ($token, $printing) {
            $entry = $service->lookup($token);
            if (! $entry) {
                return $this->response->setStatusCode(404)->setBody('Không tìm thấy phiếu.');
            }
            if (! $entry['valid']) {
                return $this->response->setStatusCode(409)->setBody('Phiếu không còn hợp lệ. Đã chặn in lại.');
            }
            $entry['events']    = $service->events((int) $entry['row']['receipt_id']);
            $entry['verifyUrl'] = site_url('cafe-receipts/verify/' . $token);
            $name               = $printing ? 'print' : 'show';

            return $this->response->setBody(view('cafe_receipts/' . $name, $entry));
        });
    }

    public function reprint(string $token): ResponseInterface
    {
        return $this->runStaff('POST', static function (CafeReceiptService $service, int $actor) use ($token) {
            $service->requestReprint($token, $actor);

            return redirect()->to(site_url('cafe-receipts/print/' . $token));
        });
    }
}
