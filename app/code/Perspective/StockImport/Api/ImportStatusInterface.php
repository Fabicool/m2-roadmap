<?php

declare(strict_types=1);

namespace Perspective\StockImport\Api;

/**
 * Progress of an async stock import.
 *
 * @api
 */
interface ImportStatusInterface
{
    /**
     * @param string $bulkUuid
     * @return \Perspective\StockImport\Api\Data\ProgressInterface
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    public function getProgress(string $bulkUuid): Data\ProgressInterface;
}
