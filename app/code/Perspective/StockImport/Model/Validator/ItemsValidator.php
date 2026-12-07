<?php

declare(strict_types=1);

namespace Perspective\StockImport\Model\Validator;

use Magento\Framework\Exception\InputException;
use Perspective\StockImport\Api\Data\StockItemInterface;
use Perspective\StockImport\Model\ItemKey;

/**
 * Synchronous request validation: shape and limits only.
 *
 * Business errors (unknown SKU, unknown warehouse, save failures) are per-item and
 * handled by the consumer, so one bad SKU never rejects the whole request.
 */
class ItemsValidator
{
    private const SKU_MAX_LENGTH = 64;
    private const CODE_MAX_LENGTH = 64;
    private const MAX_REPORTED_ERRORS = 100;

    public function __construct(
        private readonly ItemKey $itemKey,
        private readonly int $maxItems = 5000
    ) {
    }

    /**
     * @param StockItemInterface[] $items
     * @throws InputException
     */
    public function validate(array $items): void
    {
        if ($items === []) {
            throw new InputException(__('"%1" is required and must contain at least one item.', 'items'));
        }
        if (count($items) > $this->maxItems) {
            throw new InputException(
                __('Too many items: %1. The maximum per request is %2.', count($items), $this->maxItems)
            );
        }

        $exception = new InputException();
        $errors = 0;
        $seen = [];
        foreach (array_values($items) as $index => $item) {
            foreach ($this->validateItem($item, $index, $seen) as $message) {
                if (++$errors > self::MAX_REPORTED_ERRORS) {
                    break 2;
                }
                $exception->addError($message);
            }
        }
        if ($exception->wasErrorAdded()) {
            throw $exception;
        }
    }


    /**
     * @param array<string, int> $seen
     * @return \Magento\Framework\Phrase[]
     */
    private function validateItem(mixed $item, int $index, array &$seen): array
    {
        if (!$item instanceof StockItemInterface) {
            return [__('items[%1]: must be an object with sku, qty and warehouse_code.', $index)];
        }

        $errors = [];
        $sku = trim((string)$item->getSku());
        $code = trim((string)$item->getWarehouseCode());
        $qty = $item->getQty();

        if ($sku === '') {
            $errors[] = __('items[%1].sku is required.', $index);
        } elseif (mb_strlen($sku) > self::SKU_MAX_LENGTH) {
            $errors[] = __('items[%1].sku is longer than %2 characters.', $index, self::SKU_MAX_LENGTH);
        }
        if ($code === '') {
            $errors[] = __('items[%1].warehouse_code is required.', $index);
        } elseif (mb_strlen($code) > self::CODE_MAX_LENGTH) {
            $errors[] = __('items[%1].warehouse_code is longer than %2 characters.', $index, self::CODE_MAX_LENGTH);
        }
        if ($qty === null || !is_finite($qty)) {
            $errors[] = __('items[%1].qty is required and must be a number.', $index);
        } elseif ($qty < 0) {
            $errors[] = __('items[%1].qty must not be negative.', $index);
        }

        if ($sku !== '' && $code !== '') {
            $key = $this->itemKey->build($sku, $code);
            if (isset($seen[$key])) {
                $errors[] = __(
                    'items[%1]: duplicate of items[%2] (same sku "%3" and warehouse_code "%4").',
                    $index,
                    $seen[$key],
                    $sku,
                    $code
                );
            } else {
                $seen[$key] = $index;
            }
        }

        return $errors;
    }
}
