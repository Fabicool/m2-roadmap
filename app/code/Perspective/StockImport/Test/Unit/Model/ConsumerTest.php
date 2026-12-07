<?php

declare(strict_types=1);

namespace Perspective\StockImport\Test\Unit\Model;

use Perspective\StockImport\Model\Consumer;
use Perspective\StockImport\Model\Data\ImportBatch;
use Perspective\StockImport\Model\Data\StockItem;
use Perspective\StockImport\Model\ItemKey;
use Perspective\StockImport\Model\ResourceModel\ImportLog;
use Perspective\StockImport\Model\StockUpdaterInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

class ConsumerTest extends TestCase
{
    private ImportLog&MockObject $importLog;
    private StockUpdaterInterface&MockObject $updater;
    private Consumer $consumer;

    protected function setUp(): void
    {
        $this->importLog = $this->createMock(ImportLog::class);
        $this->updater = $this->createMock(StockUpdaterInterface::class);
        $this->consumer = new Consumer($this->importLog, $this->updater, new ItemKey(), new NullLogger());
    }

    public function testFailedItemDoesNotStopTheBatch(): void
    {
        $this->bulkExists();
        $this->importLog->method('getLoggedItems')->willReturn([]);
        $this->updater->expects($this->once())->method('update')->willReturn([0 => null, 1 => 'Product with SKU "B" does not exist.', 2 => null]);

        $this->importLog->expects($this->once())->method('addResults')->with($this->callback(
            function (array $rows): bool {
                $this->assertSame(['success', 'failed', 'success'], array_column($rows, 'status'));
                $this->assertNull($rows[0]['message'], 'null result means success, not "no result"');
                $this->assertSame('Product with SKU "B" does not exist.', $rows[1]['message']);
                return true;
            }
        ));

        $this->consumer->process($this->batch(['A', 'B', 'C']));
    }

    public function testRedeliveredItemsAreSkipped(): void
    {
        $this->bulkExists();
        $this->importLog->method('getLoggedItems')->willReturn([
            ['sku' => 'a', 'warehouse_code' => 'DEFAULT'],
            ['sku' => 'B', 'warehouse_code' => 'default'],
        ]);
        $this->updater->expects($this->once())->method('update')
            ->with($this->callback(fn(array $items) => array_map(fn($i) => $i->getSku(), $items) === ['C']))
            ->willReturn([0 => null]);
        $this->importLog->expects($this->once())->method('addResults');

        $this->consumer->process($this->batch(['A', 'B', 'C']));
    }

    public function testFullyProcessedBatchDoesNothing(): void
    {
        $this->bulkExists();
        $this->importLog->method('getLoggedItems')->willReturn([['sku' => 'A', 'warehouse_code' => 'default']]);
        $this->updater->expects($this->never())->method('update');
        $this->importLog->expects($this->never())->method('addResults');

        $this->consumer->process($this->batch(['A']));
    }

    public function testUnknownBulkIsSkipped(): void
    {
        $this->importLog->method('getBulk')->willReturn(null);
        $this->importLog->expects($this->never())->method('addResults');
        $this->updater->expects($this->never())->method('update');

        $this->consumer->process($this->batch(['A']));
    }

    private function bulkExists(): void
    {
        $this->importLog->method('getBulk')->willReturn(['bulk_uuid' => 'u1', 'total' => '3']);
    }

    /**
     * @param string[] $skus
     */
    private function batch(array $skus): ImportBatch
    {
        return new ImportBatch([
            'bulk_uuid' => 'u1',
            'batch_number' => 1,
            'items' => array_map(
                static fn($sku) => new StockItem(['sku' => $sku, 'qty' => 5, 'warehouse_code' => 'default']),
                $skus
            ),
        ]);
    }
}
