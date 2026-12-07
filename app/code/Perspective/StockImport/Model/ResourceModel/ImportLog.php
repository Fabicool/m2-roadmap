<?php

declare(strict_types=1);

namespace Perspective\StockImport\Model\ResourceModel;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;

/**
 * Storage of import requests (bulks) and per-item results.
 */
class ImportLog
{
    public const BULK_TABLE = 'test_stock_import_bulk';
    public const LOG_TABLE = 'test_stock_import_log';

    public const STATUS_SUCCESS = 'success';
    public const STATUS_FAILED = 'failed';

    public function __construct(
        private readonly ResourceConnection $resource
    ) {
    }

    public function createBulk(string $bulkUuid, int $total, int $batches): void
    {
        $this->connection()->insert(
            $this->resource->getTableName(self::BULK_TABLE),
            ['bulk_uuid' => $bulkUuid, 'total' => $total, 'batches' => $batches]
        );
    }

    public function deleteBulk(string $bulkUuid): void
    {
        $this->connection()->delete(
            $this->resource->getTableName(self::BULK_TABLE),
            ['bulk_uuid = ?' => $bulkUuid]
        );
    }

    /**
     * @return array{bulk_uuid: string, total: string, batches: string, created_at: string}|null
     */
    public function getBulk(string $bulkUuid): ?array
    {
        $connection = $this->connection();
        $row = $connection->fetchRow(
            $connection->select()
                ->from($this->resource->getTableName(self::BULK_TABLE))
                ->where('bulk_uuid = ?', $bulkUuid)
        );
        return $row ?: null;
    }

    /**
     * Raw (sku, warehouse_code) pairs of the given SKUs already logged for the bulk.
     *
     * @param string[] $skus
     * @return array<int, array{sku: string, warehouse_code: string}>
     */
    public function getLoggedItems(string $bulkUuid, array $skus): array
    {
        if ($skus === []) {
            return [];
        }
        $connection = $this->connection();
        return $connection->fetchAll(
            $connection->select()
                ->from($this->resource->getTableName(self::LOG_TABLE), ['sku', 'warehouse_code'])
                ->where('bulk_uuid = ?', $bulkUuid)
                ->where('sku IN (?)', array_values(array_unique($skus)))
        );
    }

    /**
     * Insert results; rows already present for (bulk_uuid, sku, warehouse_code) are ignored.
     *
     * @param array<int, array<string, mixed>> $rows
     */
    public function addResults(array $rows): int
    {
        if ($rows === []) {
            return 0;
        }
        return $this->connection()->insertArray(
            $this->resource->getTableName(self::LOG_TABLE),
            ['bulk_uuid', 'sku', 'warehouse_code', 'qty', 'status', 'message'],
            array_map(
                static fn(array $row): array => [
                    $row['bulk_uuid'],
                    $row['sku'],
                    $row['warehouse_code'],
                    $row['qty'],
                    $row['status'],
                    $row['message'],
                ],
                $rows
            ),
            AdapterInterface::INSERT_IGNORE
        );
    }

    /**
     * @return array{success: int, failed: int}
     */
    public function getCounts(string $bulkUuid): array
    {
        $connection = $this->connection();
        $pairs = $connection->fetchPairs(
            $connection->select()
                ->from($this->resource->getTableName(self::LOG_TABLE), ['status', 'cnt' => 'COUNT(*)'])
                ->where('bulk_uuid = ?', $bulkUuid)
                ->group('status')
        );
        return [
            self::STATUS_SUCCESS => (int)($pairs[self::STATUS_SUCCESS] ?? 0),
            self::STATUS_FAILED => (int)($pairs[self::STATUS_FAILED] ?? 0),
        ];
    }

    /**
     * @return array<int, array{sku: string, warehouse_code: string, message: string}>
     */
    public function getErrors(string $bulkUuid, int $limit): array
    {
        $connection = $this->connection();
        return $connection->fetchAll(
            $connection->select()
                ->from($this->resource->getTableName(self::LOG_TABLE), ['sku', 'warehouse_code', 'message'])
                ->where('bulk_uuid = ?', $bulkUuid)
                ->where('status = ?', self::STATUS_FAILED)
                ->order('log_id ASC')
                ->limit($limit)
        );
    }

    private function connection(): AdapterInterface
    {
        return $this->resource->getConnection();
    }
}
