<?php

declare(strict_types=1);

namespace Perspective\StockImport\Api\Data;

/**
 * Response of POST /V1/test/stock-import.
 *
 * @api
 */
interface ScheduleResultInterface
{
    public const BULK_UUID = 'bulk_uuid';
    public const TOTAL = 'total';
    public const BATCHES = 'batches';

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
    public function getTotal(): int;

    /**
     * @param int $total
     * @return $this
     */
    public function setTotal(int $total): self;

    /**
     * @return int
     */
    public function getBatches(): int;

    /**
     * @param int $batches
     * @return $this
     */
    public function setBatches(int $batches): self;
}
