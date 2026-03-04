<?php declare(strict_types=1);

namespace Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Operation;

use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Operation\Response;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\PaymentChargeInvoice;

class ChargePaymentResponse extends Response
{
    /*
     * chargeId string required
     */

    private $chargeId;

    /*
     * invoice object optional
     */
    private $invoice;

    public function __construct(array $data = null)
    {
        $this->invoice = new PaymentChargeInvoice();
        if ($data) {
            $this->fill($data);
        }
    }

    public function fill(array $data): void
    {
        $this->chargeId = $data['chargeId'] ?? null;
        if (isset($data['invoice'])) {
            $this->invoice->fill((array) $data['invoice']);
        }
    }

    public function getBody(): ?array
    {
        $body = [];
        if (isset($this->chargeId)) {
            $body['chargeId'] = $this->chargeId;
        }
        if (isset($this->invoice) && ($_ = $this->invoice->getBody()) !== null) {
            $body['invoice'] = $_;
        }
        return (!empty($body)) ? $body : null;
    }

    public function getChargeId(): string
    {
        return $this->chargeId;
    }

    public function getInvoice(): PaymentChargeInvoice
    {
        return $this->invoice;
    }

    public function setChargeId(string $chargeId): void
    {
        $this->chargeId = $chargeId;
    }

    public function setInvoice(PaymentChargeInvoice $invoice): void
    {
        $this->invoice = $invoice;
    }
}
