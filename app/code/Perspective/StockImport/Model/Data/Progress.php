<?php

declare(strict_types=1);

namespace Perspective\StockImport\Model\Data;

use Magento\Framework\Api\AbstractSimpleObject;
use Perspective\StockImport\Api\Data\ProgressInterface;

class Progress extends AbstractSimpleObject implements ProgressInterface
{
    public function getBulkUuid(): string
    {
        return (string)$this->_get('bulk_uuid');
    }

    public function setBulkUuid(string $bulkUuid): ProgressInterface
    {
        return $this->setData('bulk_uuid', $bulkUuid);
    }

    public function getStatus(): string
    {
        return (string)$this->_get('status');
    }

    public function setStatus(string $status): ProgressInterface
    {
        return $this->setData('status', $status);
    }

    public function getTotal(): int
    {
        return (int)$this->_get('total');
    }

    public function setTotal(int $total): ProgressInterface
    {
        return $this->setData('total', $total);
    }

    public function getProcessed(): int
    {
        return (int)$this->_get('processed');
    }

    public function setProcessed(int $processed): ProgressInterface
    {
        return $this->setData('processed', $processed);
    }

    public function getFailed(): int
    {
        return (int)$this->_get('failed');
    }

    public function setFailed(int $failed): ProgressInterface
    {
        return $this->setData('failed', $failed);
    }

    public function getErrors(): array
    {
        return $this->_get('errors') ?? [];
    }

    public function setErrors(array $errors): ProgressInterface
    {
        return $this->setData('errors', $errors);
    }
}
