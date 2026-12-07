<?php

declare(strict_types=1);

namespace Perspective\StockImport\Model;

use Magento\Framework\Exception\NoSuchEntityException;
use Perspective\StockImport\Api\Data\ErrorInterfaceFactory;
use Perspective\StockImport\Api\Data\ProgressInterface;
use Perspective\StockImport\Api\Data\ProgressInterfaceFactory;
use Perspective\StockImport\Api\ImportStatusInterface;
use Perspective\StockImport\Model\ResourceModel\ImportLog;

class ImportStatus implements ImportStatusInterface
{
    public function __construct(
        private readonly ImportLog $importLog,
        private readonly ProgressInterfaceFactory $progressFactory,
        private readonly ErrorInterfaceFactory $errorFactory,
        private readonly int $errorsLimit = 1000
    ) {
    }

    public function getProgress(string $bulkUuid): ProgressInterface
    {
        $bulk = $this->importLog->getBulk($bulkUuid);
        if ($bulk === null) {
            throw new NoSuchEntityException(__('Stock import "%1" does not exist.', $bulkUuid));
        }

        $total = (int)$bulk['total'];
        $counts = $this->importLog->getCounts($bulkUuid);
        $processed = $counts[ImportLog::STATUS_SUCCESS] + $counts[ImportLog::STATUS_FAILED];

        $errors = [];
        if ($counts[ImportLog::STATUS_FAILED] > 0) {
            foreach ($this->importLog->getErrors($bulkUuid, $this->errorsLimit) as $row) {
                $errors[] = $this->errorFactory->create()
                    ->setSku($row['sku'])
                    ->setWarehouseCode($row['warehouse_code'])
                    ->setMessage((string)$row['message']);
            }
        }

        return $this->progressFactory->create()
            ->setBulkUuid($bulkUuid)
            ->setStatus(match (true) {
                $processed === 0 => ProgressInterface::STATUS_PENDING,
                $processed >= $total => ProgressInterface::STATUS_COMPLETE,
                default => ProgressInterface::STATUS_IN_PROGRESS,
            })
            ->setTotal($total)
            ->setProcessed($processed)
            ->setFailed($counts[ImportLog::STATUS_FAILED])
            ->setErrors($errors);
    }
}
