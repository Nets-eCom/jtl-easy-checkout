<?php declare(strict_types=1);

namespace Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity;

class PaymentChargeInvoice extends Element
{
    /*
     * invoiceNumber string optional
     * The invoice number.
     */

    private $invoiceNumber = "";

    public function __construct(array $data = null)
    {
        if ($data) {
            $this->fill($data);
        }
    }

    public function fill(array $data): void
    {
        $this->invoiceNumber = $data['invoiceNumber'] ?? "";
    }

    public function getBody(): ?array
    {
        $body = [];
        if (!empty($this->invoiceNumber)) {
            $body['invoiceNumber'] = $this->invoiceNumber;
        }
        return (!empty($body)) ? $body : null;
    }

    public function getInvoiceNumber(): string
    {
        return $this->invoiceNumber;
    }

    public function setInvoiceNumber(string $invoiceNumber): void
    {
        $this->invoiceNumber = $invoiceNumber;
    }
}
