<?php

declare(strict_types=1);

namespace Perspective\StockImport\Model\StockUpdater;

use Magento\CatalogInventory\Api\StockConfigurationInterface;
use Magento\CatalogInventory\Api\StockItemCriteriaInterfaceFactory;
use Magento\CatalogInventory\Api\StockItemRepositoryInterface;
use Magento\CatalogInventory\Api\StockRegistryInterface;
use Magento\CatalogInventory\Api\Data\StockItemInterface as InventoryStockItem;
use Magento\Framework\App\ResourceConnection;
use Perspective\StockImport\Api\Data\StockItemInterface;
use Perspective\StockImport\Model\StockUpdaterInterface;

/**
 * Legacy (single-source) CatalogInventory updater.
 *
 * Batch-friendly: products are resolved with one query and stock items are loaded with one
 * repository getList() per batch; only the saves are per item (so one failure stays isolated).
 */
class StockRegistryUpdater implements StockUpdaterInterface
{
    /**
     * @param string[] $warehouseCodes codes accepted without MSI (the single default stock)
     */
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly StockItemRepositoryInterface $stockItemRepository,
        private readonly StockItemCriteriaInterfaceFactory $criteriaFactory,
        private readonly StockRegistryInterface $stockRegistry,
        private readonly StockConfigurationInterface $stockConfiguration,
        private readonly array $warehouseCodes = ['default']
    ) {
    }

    public function update(array $items): array
    {
        $results = [];
        $products = $this->resolveProducts(array_map(static fn($item) => (string)$item->getSku(), $items));
        $stockItems = $this->loadStockItems(array_column($products, 'entity_id'));

        foreach ($items as $index => $item) {
            $results[$index] = $this->updateItem($item, $products, $stockItems);
        }
        return $results;
    }

    /**
     * @param array<string, array{entity_id: string, type_id: string}> $products lower-cased SKU => row
     * @param array<int, InventoryStockItem> $stockItems product ID => stock item
     */
    private function updateItem(StockItemInterface $item, array $products, array $stockItems): ?string
    {
        $sku = (string)$item->getSku();
        $code = (string)$item->getWarehouseCode();

        if (!in_array(mb_strtolower($code), $this->warehouseCodes, true)) {
            return (string)__(
                'Unknown warehouse_code "%1". Without MSI only these are supported: %2.',
                $code,
                implode(', ', $this->warehouseCodes)
            );
        }
        $product = $products[mb_strtolower($sku)] ?? null;
        if ($product === null) {
            return (string)__('Product with SKU "%1" does not exist.', $sku);
        }
        if (!$this->stockConfiguration->isQty($product['type_id'])) {
            return (string)__('Product type "%1" does not hold qty.', $product['type_id']);
        }

        try {
            $productId = (int)$product['entity_id'];
            $stockItem = $stockItems[$productId] ?? $this->stockRegistry->getStockItem($productId);
            $qty = (float)$item->getQty();
            $stockItem->setProductId($productId);
            $stockItem->setQty($qty);
            $stockItem->setIsInStock($qty > 0);
            $this->stockItemRepository->save($stockItem);
        } catch (\Throwable $e) {
            return $e->getMessage();
        }
        return null;
    }

    /**
     * One query for the whole batch (SKU match is case-insensitive in MySQL, so key by lower case).
     *
     * @param string[] $skus
     * @return array<string, array{entity_id: string, type_id: string}>
     */
    private function resolveProducts(array $skus): array
    {
        if ($skus === []) {
            return [];
        }
        $connection = $this->resource->getConnection();
        $rows = $connection->fetchAll(
            $connection->select()
                ->from($this->resource->getTableName('catalog_product_entity'), ['entity_id', 'sku', 'type_id'])
                ->where('sku IN (?)', array_values(array_unique($skus)))
        );
        $bySku = [];
        foreach ($rows as $row) {
            $bySku[mb_strtolower($row['sku'])] = $row;
        }
        return $bySku;
    }

    /**
     * @param array<int, string> $productIds
     * @return array<int, InventoryStockItem>
     */
    private function loadStockItems(array $productIds): array
    {
        if ($productIds === []) {
            return [];
        }
        $criteria = $this->criteriaFactory->create();
        $criteria->setProductsFilter(array_map('intval', $productIds));
        $criteria->setScopeFilter($this->stockConfiguration->getDefaultScopeId());

        $byProduct = [];
        foreach ($this->stockItemRepository->getList($criteria)->getItems() as $stockItem) {
            $byProduct[(int)$stockItem->getProductId()] = $stockItem;
        }
        return $byProduct;
    }
}
