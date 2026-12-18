<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\CafeReceiptModel;
use CodeIgniter\Database\BaseConnection;
use DomainException;
use RuntimeException;
use Throwable;

final class CafeReceiptService
{
    private BaseConnection $db;
    private CafeReceiptModel $model;
    private CafeReceiptSignature $signature;

    public function __construct()
    {
        $this->db        = db_connect();
        $this->model     = new CafeReceiptModel($this->db);
        $this->signature = new CafeReceiptSignature((string) env('CAFE_RECEIPT_SIGNING_KEY', ''));
    }

    public function search(string $query): array
    {
        if ($query !== '') {
            if (! preg_match('/\A(?:CP-|POS\s*)?([0-9]{1,10})\z/i', $query, $match)) {
                return [];
            }
            $row = $this->model->bySale((int) $match[1]);

            return $row === null ? [] : [$this->inspect($row)];
        }

        return array_map(fn (array $row) => $this->inspect($row), $this->model->recent());
    }

    public function events(int $receiptId): array
    {
        return $this->model->events($receiptId);
    }

    private function inspect(array $row): array
    {
        $valid = $this->signature->check($row);
        $data  = $valid ? json_decode($row['snapshot_json'], true) : null;
        $valid = $valid && is_array($data) && (int) ($data['sale_id'] ?? 0) === (int) $row['sale_id']
            && ($data['currency'] ?? '') === 'VND' && is_numeric($data['total'] ?? null)
            && ! empty($data['items']) && $row['status'] === 'issued';

        return [
            'valid' => $valid, 'row' => $row, 'snapshot' => $valid ? $data : [],
            'code'  => $valid ? sprintf('CP-%06d', $row['sale_id']) : '—',
            'time'  => $valid ? date('d/m/Y H:i', strtotime($row['issued_at'] . ' UTC')) : '—',
        ];
    }

    public function lookup(string $token): ?array
    {
        if (! CafeReceiptSignature::isToken($token)) {
            return null;
        }
        $row = $this->model->byToken($token);
        if (! $row || ! hash_equals($row['public_token'], $token)) {
            return null;
        }

        return $this->inspect($row);
    }

    public function issue(int $saleId, int $actor, string $ref): string
    {
        $snapshot = CafeReceiptDraft::read($ref, $actor, $saleId);
        if ($actor < 1 || $saleId < 1 || ! $snapshot) {
            throw new DomainException('Phiếu đã hết hạn. Hãy mở lại giao dịch rồi thử lại.');
        }
        $old = $this->model->bySale($saleId);
        if ($old !== null) {
            return $old['public_token'];
        }
        $row = [
            'sale_id'       => $saleId,
            'public_token'  => CafeReceiptSignature::token(),
            'issued_at'     => gmdate('Y-m-d H:i:s'),
            'issued_by'     => $actor,
            'status'        => 'issued',
            'snapshot_json' => json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        ];
        $row['snapshot_hmac'] = $this->signature->sign($row);
        if (! $this->db->transBegin()) {
            throw new RuntimeException('Transaction unavailable');
        }

        try {
            $sale = $this->db->table('sales')->where('sale_id', $saleId)->get()->getRowArray();
            if (! $sale || ! isset($sale['sale_status']) || (int) $sale['sale_status'] !== (int) COMPLETED
                        || (defined('SALE_TYPE_RETURN') && isset($sale['sale_type']) && (int) $sale['sale_type'] === (int) SALE_TYPE_RETURN)) {
                throw new DomainException('Chỉ phát hành cho giao dịch bán hàng đã hoàn tất.');
            }
            $id = $this->model->insert($row, true);
            if (! $id) {
                throw new RuntimeException('Insert failed');
            }
            $this->model->record((int) $id, $actor, 'ISSUED');
            if (! $this->db->transStatus() || ! $this->db->transCommit()) {
                throw new RuntimeException('Cannot commit receipt');
            }
        } catch (Throwable $error) {
            $this->db->transRollback();
            // A unique sale_id resolves concurrent issue requests.
            $winner = $this->model->bySale($saleId);
            if ($winner !== null) {
                return $winner['public_token'];
            }

            throw $error;
        }

        return $row['public_token'];
    }

    public function requestReprint(string $token, int $actor): void
    {
        $entry = $this->lookup($token);
        if ($actor < 1 || ! $entry || ! $entry['valid']) {
            throw new DomainException('Không thể in lại phiếu này.');
        }
        $this->model->record((int) $entry['row']['receipt_id'], $actor, 'REPRINT_REQUESTED');
    }
}
