<?php

declare(strict_types=1);

namespace Perspective\StockImport\Test\Unit\Model\Validator;

use Magento\Framework\Exception\InputException;
use Perspective\StockImport\Model\Data\StockItem;
use Perspective\StockImport\Model\ItemKey;
use Perspective\StockImport\Model\Validator\ItemsValidator;
use PHPUnit\Framework\TestCase;

class ItemsValidatorTest extends TestCase
{
    public function testValidItemsPass(): void
    {
        (new ItemsValidator(new ItemKey()))->validate([
            $this->item('A', 1, 'default'),
            $this->item('B', 0, 'default'),
            $this->item('A', 3, 'kyiv'),
        ]);
        $this->addToAssertionCount(1);
    }

    public function testEmptyRequestIsRejected(): void
    {
        $this->expectException(InputException::class);
        (new ItemsValidator(new ItemKey()))->validate([]);
    }

    public function testMaxItemsLimit(): void
    {
        $this->expectException(InputException::class);
        $this->expectExceptionMessage('Too many items: 3. The maximum per request is 2.');
        (new ItemsValidator(new ItemKey(), 2))->validate([
            $this->item('A', 1, 'default'),
            $this->item('B', 1, 'default'),
            $this->item('C', 1, 'default'),
        ]);
    }

    public function testAllItemErrorsAreCollected(): void
    {
        try {
            (new ItemsValidator(new ItemKey()))->validate([
                $this->item('', 1, 'default'),
                $this->item('A', -1, 'default'),
                $this->item('B', 1, ''),
                new StockItem(['sku' => 'C', 'warehouse_code' => 'default']),
            ]);
            $this->fail('InputException expected');
        } catch (InputException $e) {
            $messages = array_map(static fn($error) => (string)$error->getMessage(), $e->getErrors());
            $this->assertSame([
                'items[0].sku is required.',
                'items[1].qty must not be negative.',
                'items[2].warehouse_code is required.',
                'items[3].qty is required and must be a number.',
            ], $messages);
        }
    }

    public function testDuplicateSkuAndWarehouseIsCaseInsensitive(): void
    {
        $this->expectException(InputException::class);
        (new ItemsValidator(new ItemKey()))->validate([
            $this->item('Sku-1', 1, 'default'),
            $this->item(' sku-1 ', 5, 'DEFAULT'),
        ]);
    }

    private function item(string $sku, float $qty, string $code): StockItem
    {
        return new StockItem(['sku' => $sku, 'qty' => $qty, 'warehouse_code' => $code]);
    }
}
