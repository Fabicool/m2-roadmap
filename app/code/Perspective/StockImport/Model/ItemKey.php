<?php

declare(strict_types=1);

namespace Perspective\StockImport\Model;

/**
 * Identity of one item inside a bulk: duplicate check in the request and idempotency in the consumer.
 * Case-insensitive, like SKU matching in MySQL.
 */
class ItemKey
{
    public function build(string $sku, string $warehouseCode): string
    {
        return mb_strtolower(trim($sku)) . '|' . mb_strtolower(trim($warehouseCode));
    }
}
