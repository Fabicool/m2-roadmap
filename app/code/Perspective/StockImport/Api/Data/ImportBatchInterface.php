<?php

declare(strict_types=1);

namespace Perspective\StockImport\Api\Data;

/**
 * Queue message: one batch (up to batchSize items) of a bulk import.
 *
 * @api
 */
interface ImportBatchInterface
{
    public const BULK_UUID = 'bulk_uuid';
    public const BATCH_NUMBER = 'batch_number';
    public const ITEMS = 'items';

    /**
     * @return string
     */
    public function getBulkUuid(): string;

    /**
     * @param string $bulkUuid
     * @return $this
     */
    public function setBulkUuid(string $bulkUuid): self;

    /**
     * @return int
     */
    public function getBatchNumber(): int;

    /**
     * @param int $batchNumber
     * @return $this
     */
    public function setBatchNumber(int $batchNumber): self;

    /**
     * @return \Perspective\StockImport\Api\Data\StockItemInterface[]
     */
    public function getItems(): array;

    /**
     * @param \Perspective\StockImport\Api\Data\StockItemInterface[] $items
     * @return $this
     */
    public function setItems(array $items): self;
}
