<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Copy the server-side data already prepared for the POS receipt. The issue
 * POST carries only a short-lived random reference, never client totals.
 */
final class CafeReceiptDraft
{
    public static function capture(int $saleId, int $actor, array $cart, mixed $total, string $soldAt, array $config): ?string
    {
        $currency = strtoupper(trim((string) ($config['currency_code'] ?? '')));
        $symbol   = strtolower(trim((string) ($config['currency_symbol'] ?? '')));
        if ($currency === '' && in_array($symbol, ['₫', 'đ', 'Đ', 'vnd', 'vnđ', 'vnĐ'], true)) {
            $currency = 'VND';
        }
        if ($saleId < 1 || $actor < 1 || ! is_numeric($total) || (float) $total < 0 || $currency !== 'VND') {
            return null;
        }
        $items = [];

        foreach ($cart as $item) {
            if (! is_array($item) || (defined('PRINT_YES') && ($item['print_option'] ?? -1) !== PRINT_YES)) {
                continue;
            }
            $qty   = $item['quantity'] ?? null;
            $price = $item['price'] ?? null;
            if (! is_numeric($qty) || ! is_numeric($price)) {
                return null;
            }
            $items[] = [
                'name'        => trim((string) ($item['name'] ?? '') . ' ' . (string) ($item['attribute_values'] ?? '')),
                'description' => empty($config['receipt_show_description']) ? '' : (string) ($item['description'] ?? ''),
                'quantity'    => (string) $qty,
                'unit_price'  => (string) $price,
            ];
        }
        if (! $items) {
            return null;
        }
        $reference          = bin2hex(random_bytes(16));
        $session            = session();
        $drafts             = (array) $session->get('cafe_receipt_drafts');
        $drafts             = array_filter($drafts, static fn ($draft) => (int) ($draft['expires'] ?? 0) >= time());
        $drafts[$reference] = [
            'actor' => $actor, 'expires' => time() + 600,
            'data'  => [
                'version'   => 1, 'currency' => $currency, 'sale_id' => $saleId,
                'sale_time' => $soldAt, 'total' => (string) $total, 'items' => $items,
                'company'   => trim((string) ($config['company'] ?? '')) ?: 'Cafe POS',
            ],
        ];
        $session->set('cafe_receipt_drafts', array_slice($drafts, -8, null, true));

        return $reference;
    }

    public static function read(string $reference, int $actor, int $saleId): ?array
    {
        $draft = ((array) session()->get('cafe_receipt_drafts'))[$reference] ?? null;
        if (! $draft || $draft['actor'] !== $actor || $draft['data']['sale_id'] !== $saleId || $draft['expires'] < time()) {
            return null;
        }

        return $draft['data'];
    }
}
