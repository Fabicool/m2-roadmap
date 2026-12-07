<?php

declare(strict_types=1);

namespace Perspective\StockImport\Api\Data;

/**
 * Response of GET /V1/test/stock-import/:bulkUuid.
 *
 * "processed" counts every handled item (succeeded + failed); "failed" is the failed subset.
 *
 * @api
 */
interface ProgressInterface
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_COMPLETE = 'complete';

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
     * @return string
     */
    public function getStatus(): string;

    /**
     * @param string $status
     * @return $this
     */
    public function setStatus(string $status): self;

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
    public function getProcessed(): int;

    /**
     * @param int $processed
     * @return $this
     */
    public function setProcessed(int $processed): self;

    /**
     * @return int
     */
    public function getFailed(): int;

    /**
     * @param int $failed
     * @return $this
     */
    public function setFailed(int $failed): self;

    /**
     * @return \Perspective\StockImport\Api\Data\ErrorInterface[]
     */
    public function getErrors(): array;

    /**
     * @param \Perspective\StockImport\Api\Data\ErrorInterface[] $errors
     * @return $this
     */
    public function setErrors(array $errors): self;
}
