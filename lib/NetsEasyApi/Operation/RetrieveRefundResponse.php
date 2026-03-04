<?php declare(strict_types=1);

namespace Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Operation;

use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Operation\Response;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\InvoiceDetails;

class RetrieveRefundResponse extends Response
{
    /*
     * refundId string (uuid) required
     * The refund identifier (a UUID).
     */

    private $refundId;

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
        $this->invoiceDetails = new InvoiceDetails();

        if ($data) {
            $this->fill($data);
        }
    }

    public function fill(array $data): void
    {
        $this->refundId = $data['refundId'] ?? "";
        $this->amount = $data['amount'] ?? 0;
        if (isset($data['invoiceDetails'])) {
            $this->invoiceDetails->fill((array) $data['invoiceDetails']);
        }
    }

    public function getBody(): ?array
    {
        $body = [];
        if (!empty($this->refundId)) {
            $body['refundId'] = $this->refundId;
        }
        if (isset($this->amount)) {
            $body['amount'] = $this->amount;
        }
        if (isset($this->invoiceDetails) && ($_ = $this->invoiceDetails->getBody()) !== null) {
            $body['invoiceDetails'] = $_;
        }

        return (!empty($body)) ? $body : null;
    }

    public function getRefundId(): string
    {
        return $this->refundId;
    }

    public function getAmount(): float
    {
        return $this->amount / 100;
    }

    public function getInvoiceDetails(): InvoiceDetails
    {
        return $this->invoiceDetails;
    }

    public function setRefundId(string $refundId): void
    {
        $this->refundId = $refundId;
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
