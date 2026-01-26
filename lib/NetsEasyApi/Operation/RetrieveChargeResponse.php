<?php declare(strict_types=1);

namespace Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Operation;

use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Operation\Response;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\InvoiceDetails;

class RetrieveChargeResponse extends Response
{
    /*
     * chargeId string (uuid) required
     * The charge identifier (a UUID).
     */

    private $chargeId;

    /*
     * amount integer (int32) required
     * The amount, for example 10000.
     */
    private $amount;

    /*
     * invoiceDetails object optional
     * Information about an publicly accessible invoice.
     */
    private $invoiceDetails;

    public function __construct(array $data = null)
    {
        if ($data) {
            $this->fill($data);
        }
    }

    public function fill(array $data): void
    {
        $this->chargeId = $data['chargeId'] ?? null;
        $this->amount = $data['amount'] ?? null;
        if (isset($data['invoiceDetails'])) {
            $this->invoiceDetails->fill((array) $data['invoiceDetails']);
        }
    }

    public function getBody(): ?array
    {
        $body = [];
        if (isset($this->chargeId)) {
            $body['chargeId'] = $this->chargeId;
        }
        if (isset($this->amount)) {
            $body['amount'] = $this->amount;
        }
        if (isset($this->invoiceDetails) && ($_ = $this->invoiceDetails->getBody()) !== null) {
            $body['invoiceDetails'] = $_;
        }

        return (!empty($body)) ? $body : null;
    }

    public function getChargeId(): string
    {
        return $this->chargeId;
    }

    public function getAmount(): float
    {
        return $this->amount / 100;
    }

    public function getInvoiceDetails(): InvoiceDetails
    {
        return $this->invoiceDetails;
    }

    public function setChargeId(string $chargeId): void
    {
        $this->chargeId = $chargeId;
    }

    public function setAmount($amount): void
    {
        $this->amount = (int) (is_float($amount) ? $this->setFloatAmount($amount) : $amount);
    }

    public function setInvoiceDetails(InvoiceDetails $invoiceDetails): void
    {
        $this->invoiceDetails = $invoiceDetails;
    }
}
