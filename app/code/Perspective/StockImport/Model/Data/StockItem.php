<?php

declare(strict_types=1);

namespace Perspective\StockImport\Model\Data;

use Magento\Framework\Api\AbstractSimpleObject;
use Perspective\StockImport\Api\Data\StockItemInterface;

class StockItem extends AbstractSimpleObject implements StockItemInterface
{
    public function getSku(): ?string
    {
        $sku = $this->_get(self::SKU);
        return $sku === null ? null : (string)$sku;
    }

    public function setSku(string $sku): StockItemInterface
    {
        return $this->setData(self::SKU, $sku);
    }

    public function getQty(): ?float
    {
        $qty = $this->_get(self::QTY);
        return $qty === null ? null : (float)$qty;
    }

    public function setQty(float $qty): StockItemInterface
    {
        return $this->setData(self::QTY, $qty);
    }

    public function getWarehouseCode(): ?string
    {
        $code = $this->_get(self::WAREHOUSE_CODE);
        return $code === null ? null : (string)$code;
    }

    public function setWarehouseCode(string $warehouseCode): StockItemInterface
    {
        return $this->setData(self::WAREHOUSE_CODE, $warehouseCode);
    }
}
