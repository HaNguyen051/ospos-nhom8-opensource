<?php

namespace App\Controllers;

use App\Services\CafeReceiptService;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

final class CafeReceiptVerify extends BaseController
{
    public function show(string $token): ResponseInterface
    {
        helper('url');
        $response = $this->response->setHeader('Cache-Control', 'private, no-store')
            ->setHeader('Referrer-Policy', 'no-referrer')->setHeader('X-Robots-Tag', 'noindex, nofollow');
        $data   = ['valid' => false, 'message' => 'Không tìm thấy phiếu'];
        $status = 404;

        try {
            $entry = (new CafeReceiptService())->lookup($token);
            if ($entry && $entry['valid']) {
                $status = 200;
                $data   = [
                    'valid' => true, 'code' => $entry['code'], 'time' => $entry['time'],
                    'total' => $entry['snapshot']['total'],
                ];
            } elseif ($entry) {
                $status          = 409;
                $data['message'] = 'Phiếu không hợp lệ';
            }
        } catch (Throwable $error) {
            $status          = 503;
            $data['message'] = 'Tạm thời chưa thể xác thực';
        }

        return $response->setStatusCode($status)->setBody(view('cafe_receipts/verify', $data));
    }
}
