<?php

declare(strict_types=1);

namespace Perspective\StockImport\Model;

use Perspective\StockImport\Api\Data\ImportBatchInterface;
use Perspective\StockImport\Api\Data\StockItemInterface;
use Perspective\StockImport\Model\ResourceModel\ImportLog;
use Psr\Log\LoggerInterface;

/**
 * Handler of the "test.stock.import" queue: one message = one batch.
 *
 * Idempotency: every item gets exactly one row in test_stock_import_log (unique bulk+sku+warehouse).
 * Items already logged are skipped on redelivery, and qty is absolute (set, not add), so even a
 * crash between the stock save and the log insert can't double anything.
 */
class Consumer
{
    public function __construct(
        private readonly ImportLog $importLog,
        private readonly StockUpdaterInterface $stockUpdater,
        private readonly ItemKey $itemKey,
        private readonly LoggerInterface $logger
    ) {
    }

    public function process(ImportBatchInterface $batch): void
    {
        $bulkUuid = $batch->getBulkUuid();
        $context = ['bulk_uuid' => $bulkUuid, 'batch' => $batch->getBatchNumber()];

        if ($this->importLog->getBulk($bulkUuid) === null) {
            $this->logger->warning('Stock import: unknown bulk, batch skipped', $context);
            return;
        }

        $items = $this->withoutProcessed($bulkUuid, $batch->getItems());
        if ($items === []) {
            $this->logger->info('Stock import: batch already processed (redelivery), skipped', $context);
            return;
        }

        $results = $this->stockUpdater->update($items);

        $rows = [];
        $failed = 0;
        foreach ($items as $index => $item) {
            // array_key_exists, not "??": null is a valid result and means success.
            $error = array_key_exists($index, $results)
                ? $results[$index]
                : (string)__('No result returned by the stock updater.');
            $failed += $error === null ? 0 : 1;
            $rows[] = [
                'bulk_uuid' => $bulkUuid,
                'sku' => trim((string)$item->getSku()),
                'warehouse_code' => trim((string)$item->getWarehouseCode()),
                'qty' => (float)$item->getQty(),
                'status' => $error === null ? ImportLog::STATUS_SUCCESS : ImportLog::STATUS_FAILED,
                'message' => $error,
            ];
        }
        $this->importLog->addResults($rows);

        $this->logger->info(
            'Stock import: batch processed',
            $context + ['items' => count($items), 'failed' => $failed, 'skipped' => count($batch->getItems()) - count($items)]
        );
    }

    /**
     * @param StockItemInterface[] $items
     * @return StockItemInterface[] list of items with no log row yet
     */
    private function withoutProcessed(string $bulkUuid, array $items): array
    {
        $skus = array_map(static fn($item) => trim((string)$item->getSku()), $items);
        $done = [];
        foreach ($this->importLog->getLoggedItems($bulkUuid, $skus) as $row) {
            $done[$this->itemKey->build($row['sku'], $row['warehouse_code'])] = true;
        }

        return array_values(array_filter(
            $items,
            fn($item) => !isset($done[$this->itemKey->build((string)$item->getSku(), (string)$item->getWarehouseCode())])
        ));
    }
}
