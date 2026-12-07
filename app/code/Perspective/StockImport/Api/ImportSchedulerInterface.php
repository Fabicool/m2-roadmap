<?php

declare(strict_types=1);

namespace Perspective\StockImport\Api;

/**
 * Accepts a stock import request and queues it for async processing.
 *
 * @api
 */
interface ImportSchedulerInterface
{
    /**
     * Validate items, publish them to the queue in batches and return the bulk UUID right away.
     *
     * @param \Perspective\StockImport\Api\Data\StockItemInterface[] $items
     * @return \Perspective\StockImport\Api\Data\ScheduleResultInterface
     * @throws \Magento\Framework\Exception\InputException
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function schedule(array $items): Data\ScheduleResultInterface;
}
