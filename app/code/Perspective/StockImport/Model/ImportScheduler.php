<?php

declare(strict_types=1);

namespace Perspective\StockImport\Model;

use Magento\Framework\DataObject\IdentityGeneratorInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\MessageQueue\PublisherInterface;
use Perspective\StockImport\Api\Data\ImportBatchInterfaceFactory;
use Perspective\StockImport\Api\Data\ScheduleResultInterface;
use Perspective\StockImport\Api\Data\ScheduleResultInterfaceFactory;
use Perspective\StockImport\Api\ImportSchedulerInterface;
use Perspective\StockImport\Model\ResourceModel\ImportLog;
use Perspective\StockImport\Model\Validator\ItemsValidator;
use Psr\Log\LoggerInterface;

class ImportScheduler implements ImportSchedulerInterface
{
    public const TOPIC = 'test.stock.import';

    public function __construct(
        private readonly ItemsValidator $validator,
        private readonly IdentityGeneratorInterface $identityGenerator,
        private readonly ImportLog $importLog,
        private readonly PublisherInterface $publisher,
        private readonly ImportBatchInterfaceFactory $batchFactory,
        private readonly ScheduleResultInterfaceFactory $resultFactory,
        private readonly LoggerInterface $logger,
        private readonly int $batchSize = 200
    ) {
    }

    public function schedule(array $items): ScheduleResultInterface
    {
        $this->validator->validate($items);

        $items = array_values($items);
        $bulkUuid = $this->identityGenerator->generateId();
        $chunks = array_chunk($items, max(1, $this->batchSize));

        // The bulk row goes first: progress must exist before any consumer can pick a batch up.
        $this->importLog->createBulk($bulkUuid, count($items), count($chunks));
        try {
            foreach ($chunks as $number => $chunk) {
                $batch = $this->batchFactory->create();
                $batch->setBulkUuid($bulkUuid)
                    ->setBatchNumber($number + 1)
                    ->setItems($chunk);
                $this->publisher->publish(self::TOPIC, $batch);
            }
        } catch (\Throwable $e) {
            // Batches published so far will find no bulk row and be skipped by the consumer.
            $this->importLog->deleteBulk($bulkUuid);
            $this->logger->critical('Stock import: publishing failed', ['bulk_uuid' => $bulkUuid, 'exception' => $e]);
            throw new LocalizedException(__('The import could not be queued. Please try again later.'), $e);
        }

        return $this->resultFactory->create()
            ->setBulkUuid($bulkUuid)
            ->setTotal(count($items))
            ->setBatches(count($chunks));
    }
}
