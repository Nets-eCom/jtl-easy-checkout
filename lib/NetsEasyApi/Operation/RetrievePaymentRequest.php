<?php declare(strict_types=1);

namespace Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Operation;

use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Operation\Request;

class RetrievePaymentRequest extends Request
{

    protected $path = "/payments/%s";
    protected $method = "GET";

    public function __construct($paymentId)
    {
        $this->params[] = $paymentId;
    }

    public function fill(array $data): void
    {

    }

    public function getBody(): ?array
    {
        return [];
    }

    public function getShortName()
    {
        return "RetrievePaymentRequest";
    }
}
