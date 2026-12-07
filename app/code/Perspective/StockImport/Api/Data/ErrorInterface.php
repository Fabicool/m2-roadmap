<?php

declare(strict_types=1);

namespace Perspective\StockImport\Api\Data;

/**
 * Failed item of an import.
 *
 * @api
 */
interface ErrorInterface
{
    /**
     * @return string
     */
    public function getSku(): string;

    /**
     * @param string $sku
     * @return $this
     */
    public function setSku(string $sku): self;

    /**
     * @return string
     */
    public function getWarehouseCode(): string;

    /**
     * @param string $warehouseCode
     * @return $this
     */
    public function setWarehouseCode(string $warehouseCode): self;

    /**
     * @return string
     */
    public function getMessage(): string;

    /**
     * @param string $message
     * @return $this
     */
    public function setMessage(string $message): self;
}
