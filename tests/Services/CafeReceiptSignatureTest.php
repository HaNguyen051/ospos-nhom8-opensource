<?php

declare(strict_types=1);

namespace Tests\Services;

use App\Services\CafeReceiptSignature;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class CafeReceiptSignatureTest extends TestCase
{
    public function testCheck_AcceptsOriginalAndRejectsChangedFields(): void
    {
        $signature = new CafeReceiptSignature(bin2hex(random_bytes(32)));
        $data      = [
            'sale_id'       => 123,
            'issued_at'     => '2026-12-16 10:00:00',
            'issued_by'     => 1,
            'public_token'  => CafeReceiptSignature::token(),
            'status'        => 'issued',
            'snapshot_json' => '{"total":"95000","currency":"VND"}',
        ];
        $data['snapshot_hmac'] = $signature->sign($data);
        self::assertTrue($signature->check($data));

        foreach ([
            'sale_id'       => 124,
            'issued_at'     => '2026-12-16 10:10:00',
            'issued_by'     => 2,
            'public_token'  => CafeReceiptSignature::token(),
            'status'        => 'void',
            'snapshot_json' => '{"total":"195000","currency":"VND"}',
            'snapshot_hmac' => str_repeat('0', 64),
        ] as $field => $changed) {
            self::assertFalse($signature->check(array_replace($data, [$field => $changed])), $field);
        }

        $another = new CafeReceiptSignature(bin2hex(random_bytes(32)));
        self::assertFalse($another->check($data));
    }

    public function testIsToken_RejectsInvalidFormat(): void
    {
        self::assertTrue(CafeReceiptSignature::isToken(CafeReceiptSignature::token()));
        self::assertFalse(CafeReceiptSignature::isToken('123'));
        self::assertFalse(CafeReceiptSignature::isToken(str_repeat('z', 40)));
    }

    public function testConstruct_RejectsShortKey(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new CafeReceiptSignature('short');
    }
}
