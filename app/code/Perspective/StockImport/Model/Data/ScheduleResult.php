<?php

declare(strict_types=1);

namespace Perspective\StockImport\Model\Data;

use Magento\Framework\Api\AbstractSimpleObject;
use Perspective\StockImport\Api\Data\ScheduleResultInterface;

class ScheduleResult extends AbstractSimpleObject implements ScheduleResultInterface
{
    public function getBulkUuid(): string
    {
        return (string)$this->_get(self::BULK_UUID);
    }

    public function setBulkUuid(string $bulkUuid): ScheduleResultInterface
    {
        return $this->setData(self::BULK_UUID, $bulkUuid);
    }

    public function getTotal(): int
    {
        return (int)$this->_get(self::TOTAL);
    }

    public function setTotal(int $total): ScheduleResultInterface
    {
        return $this->setData(self::TOTAL, $total);
    }

    public function getBatches(): int
    {
        return (int)$this->_get(self::BATCHES);
    }

    public function setBatches(int $batches): ScheduleResultInterface
    {
        return $this->setData(self::BATCHES, $batches);
    }
}
