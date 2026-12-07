<?php

declare(strict_types=1);

namespace Perspective\StockImport\Model\Data;

use Magento\Framework\Api\AbstractSimpleObject;
use Perspective\StockImport\Api\Data\ImportBatchInterface;

class ImportBatch extends AbstractSimpleObject implements ImportBatchInterface
{
    public function getBulkUuid(): string
    {
        return (string)$this->_get(self::BULK_UUID);
    }

    public function setBulkUuid(string $bulkUuid): ImportBatchInterface
    {
        return $this->setData(self::BULK_UUID, $bulkUuid);
    }

    public function getBatchNumber(): int
    {
        return (int)$this->_get(self::BATCH_NUMBER);
    }

    public function setBatchNumber(int $batchNumber): ImportBatchInterface
    {
        return $this->setData(self::BATCH_NUMBER, $batchNumber);
    }

    public function getItems(): array
    {
        return $this->_get(self::ITEMS) ?? [];
    }

    public function setItems(array $items): ImportBatchInterface
    {
        return $this->setData(self::ITEMS, $items);
    }
}
