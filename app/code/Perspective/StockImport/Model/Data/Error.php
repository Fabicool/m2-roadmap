<?php

declare(strict_types=1);

namespace Perspective\StockImport\Model\Data;

use Magento\Framework\Api\AbstractSimpleObject;
use Perspective\StockImport\Api\Data\ErrorInterface;

class Error extends AbstractSimpleObject implements ErrorInterface
{
    public function getSku(): string
    {
        return (string)$this->_get('sku');
    }

    public function setSku(string $sku): ErrorInterface
    {
        return $this->setData('sku', $sku);
    }

    public function getWarehouseCode(): string
    {
        return (string)$this->_get('warehouse_code');
    }

    public function setWarehouseCode(string $warehouseCode): ErrorInterface
    {
        return $this->setData('warehouse_code', $warehouseCode);
    }

    public function getMessage(): string
    {
        return (string)$this->_get('message');
    }

    public function setMessage(string $message): ErrorInterface
    {
        return $this->setData('message', $message);
    }
}
