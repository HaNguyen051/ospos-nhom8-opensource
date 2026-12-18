<?php

declare(strict_types=1);

use App\Services\CafeReceiptSignature;

require_once dirname(__DIR__) . '/app/Services/CafeReceiptSignature.php';

function receiptCheck(bool $result, string $label): void
{
    if (!$result) {
        fwrite(STDERR, "FAIL $label\n");
        exit(1);
    }
    echo "PASS $label\n";
}

$signer = new CafeReceiptSignature(bin2hex(random_bytes(32)));
$other = new CafeReceiptSignature(bin2hex(random_bytes(32)));
$token = CafeReceiptSignature::token();
$row = [
    'sale_id' => 123, 'issued_by' => 1, 'issued_at' => '2026-12-09 02:24:00',
    'public_token' => $token, 'status' => 'issued',
    'snapshot_json' => '{"sale_id":123,"total":"95000","currency":"VND"}',
];
$row['snapshot_hmac'] = $signer->sign($row);
receiptCheck($signer->check($row), 'Original data');
receiptCheck(!$other->check($row), 'Wrong key');
receiptCheck(CafeReceiptSignature::isToken($token), 'Token format');
receiptCheck(!CafeReceiptSignature::isToken('bad-token'), 'Invalid token');
receiptCheck(CafeReceiptSignature::token() !== $token, 'Fresh token');
foreach ([
    'sale_id' => 124,
    'public_token' => CafeReceiptSignature::token(),
    'status' => 'inactive',
    'issued_at' => '2026-12-09 03:24:00',
    'issued_by' => 7,
    'snapshot_json' => str_replace('95000', '195000', $row['snapshot_json']),
    'snapshot_hmac' => 'wrong',
] as $field => $value) {
    $changed = $row;
    $changed[$field] = $value;
    receiptCheck(!$signer->check($changed), "Changed $field");
}
try {
    new CafeReceiptSignature('short');
    receiptCheck(false, 'Reject short key');
} catch (InvalidArgumentException) {
    receiptCheck(true, 'Reject short key');
}
