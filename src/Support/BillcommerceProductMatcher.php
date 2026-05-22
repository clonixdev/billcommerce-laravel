<?php

namespace Clonixdev\Billcommerce\Support;

class BillcommerceProductMatcher
{
    public static function matches(array $payload, ?string $productId = null, array $skus = []): bool
    {
        $items = $payload['items'] ?? [];

        foreach ($items as $item) {
            $pid = $item['product_id'] ?? null;
            $sku = $item['product_sku'] ?? null;

            if ($productId && $pid && (string) $pid === (string) $productId) {
                return true;
            }

            if ($sku !== null && $sku !== '' && in_array((string) $sku, $skus, true)) {
                return true;
            }
        }

        return false;
    }

    public static function originMatches(array $payload, ?string $expectedOrigin = null): bool
    {
        $expectedOrigin = $expectedOrigin ?? config('billcommerce.origin', 'app');
        $extra = $payload['extra'] ?? [];
        $origin = $extra['origin'] ?? $payload['origin'] ?? null;

        return $origin === null || (string) $origin === (string) $expectedOrigin;
    }
}
