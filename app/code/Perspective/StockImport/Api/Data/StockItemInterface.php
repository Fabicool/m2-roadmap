<?php

declare(strict_types=1);

namespace Perspective\StockImport\Api\Data;

/**
 * One row of the import request: set qty of a SKU in a warehouse.
 *
 * @api
 */
interface StockItemInterface
{
    public const SKU = 'sku';
    public const QTY = 'qty';
    public const WAREHOUSE_CODE = 'warehouse_code';

    /**
     * @return string|null
     */
    public function getSku(): ?string;

    /**
     * @param string $sku
     * @return $this
     */
    public function setSku(string $sku): self;

    /**
     * @return float|null
     */
    public function getQty(): ?float;

    /**
     * @param float $qty
     * @return $this
     */
    public function setQty(float $qty): self;

    /**
     * @return string|null
     */
    public function getWarehouseCode(): ?string;

    /**
     * @param string $warehouseCode
     * @return $this
     */
    public function setWarehouseCode(string $warehouseCode): self;
}
