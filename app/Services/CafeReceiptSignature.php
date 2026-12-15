<?php

declare(strict_types=1);

namespace App\Services;

use InvalidArgumentException;

final class CafeReceiptSignature
{
    private string $key;

    public function __construct(string $hex)
    {
        if (! preg_match('/\A[0-9a-fA-F]{64}\z/', $hex)) {
            throw new InvalidArgumentException('Set CAFE_RECEIPT_SIGNING_KEY to 32 random bytes encoded as hex.');
        }
        $this->key = hex2bin($hex);
    }

    public static function token(): string
    {
        return bin2hex(random_bytes(20));
    }

    public static function isToken(string $token): bool
    {
        return preg_match('/\A[0-9a-f]{40}\z/', $token) === 1;
    }

    public function sign(array $row): string
    {
        $fields = ['cafe-pos/receipt/1'];

        foreach (['sale_id', 'public_token', 'issued_at', 'issued_by', 'status', 'snapshot_json'] as $key) {
            if (! isset($row[$key])) {
                throw new InvalidArgumentException("Missing field {$key}");
            }
            $fields[] = (string) $row[$key];
        }

        return hash_hmac('sha256', json_encode($fields, JSON_THROW_ON_ERROR), $this->key);
    }

    public function check(array $row): bool
    {
        return self::isToken((string) ($row['public_token'] ?? ''))
            && hash_equals($this->sign($row), (string) ($row['snapshot_hmac'] ?? ''));
    }
}
