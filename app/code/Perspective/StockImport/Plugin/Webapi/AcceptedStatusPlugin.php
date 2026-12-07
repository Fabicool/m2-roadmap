<?php

declare(strict_types=1);

namespace Perspective\StockImport\Plugin\Webapi;

use Magento\Framework\Webapi\Rest\Request;
use Magento\Framework\Webapi\Rest\Response;
use Magento\Webapi\Controller\Rest\SynchronousRequestProcessor;

/**
 * POST /V1/test/stock-import only queues work, so it answers 202 Accepted instead of 200.
 */
class AcceptedStatusPlugin
{
    private const ROUTE_PATTERN = '#^/V1/test/stock-import/?$#';

    public function __construct(
        private readonly Response $response
    ) {
    }

    public function afterProcess(SynchronousRequestProcessor $subject, mixed $result, Request $request): mixed
    {
        if ($request->getHttpMethod() === Request::HTTP_METHOD_POST
            && preg_match(self::ROUTE_PATTERN, (string)$request->getPathInfo()) === 1
            && !$this->response->isException()
        ) {
            $this->response->setStatusCode(Response::STATUS_CODE_202);
        }
        return $result;
    }
}
