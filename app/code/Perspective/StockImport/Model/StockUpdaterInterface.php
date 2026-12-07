<?php

declare(strict_types=1);

namespace Perspective\StockImport\Model;

use Perspective\StockImport\Api\Data\StockItemInterface;

/**
 * Applies absolute qty values. Implementations must not throw for a single bad item.
 */
interface StockUpdaterInterface
{
    /**
     * @param StockItemInterface[] $items list (0-based keys)
     * @return array<int, string|null> per item index: null on success, error message on failure
     */
    public function update(array $items): array;
}
