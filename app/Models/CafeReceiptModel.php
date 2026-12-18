<?php

namespace App\Models;

use CodeIgniter\Model;
use RuntimeException;

final class CafeReceiptModel extends Model
{
    protected $table         = 'cafe_receipts';
    protected $primaryKey    = 'receipt_id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'sale_id', 'public_token', 'snapshot_json', 'snapshot_hmac', 'issued_by', 'issued_at', 'status',
    ];

    public function bySale(int $id): ?array
    {
        return $this->where('sale_id', $id)->first();
    }

    public function byToken(string $token): ?array
    {
        return $this->where('public_token', $token)->first();
    }

    public function recent(): array
    {
        return $this->orderBy('receipt_id', 'DESC')->findAll(50);
    }

    public function events(int $id): array
    {
        return $this->db->table('cafe_receipt_events')->where('receipt_id', $id)
            ->orderBy('event_id', 'DESC')->get()->getResultArray();
    }

    public function record(int $id, int $actor, string $event): void
    {
        $ok = $this->db->table('cafe_receipt_events')->insert([
            'receipt_id'  => $id, 'event_type' => $event,
            'employee_id' => $actor, 'created_at' => gmdate('Y-m-d H:i:s'),
        ]);
        if (! $ok) {
            throw new RuntimeException('Cannot record receipt event.');
        }
    }
}
