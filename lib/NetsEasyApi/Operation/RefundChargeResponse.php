<?php declare(strict_types=1);

namespace Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Operation;

use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Operation\Response;

class RefundChargeResponse extends Response
{
    /*
     * refundId string required
     */

    private $refundId;

    public function __construct(array $data = null)
    {
        if ($data) {
            $this->fill($data);
        }
    }

    public function fill(array $data): void
    {
        $this->refundId = $data['refundId'] ?? null;
    }

    public function getBody(): ?array
    {
        $body = [];
        if (isset($this->refundId)) {
            $body['refundId'] = $this->refundId;
        }
        return (!empty($body)) ? $body : null;
    }

    public function getRefundId(): string
    {
        return $this->refundId;
    }

    public function setRefundId(string $refundId): void
    {
        $this->refundId = $refundId;
    }
}
