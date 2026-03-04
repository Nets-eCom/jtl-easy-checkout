<?php declare(strict_types=1);

namespace Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity;

use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\Element;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\InvoiceDetails;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\CardDetails;

class PaymentDetails extends Element
{
    /*
     * paymentType string optional
     * The type of payment. Possible values are: 'CARD', 'INVOICE', 'A2A',
     * 'INSTALLMENT', 'WALLET', and 'PREPAID-INVOICE'.
     */

    private $paymentType = "";

    /*
     * paymentMethod string optional
     * The payment method, for example Visa or Mastercard.
     */
    private $paymentMethod = "";

    /*
     * invoiceDetails object optional
     */
    private $invoiceDetails;

    /*
     * invoiceDetails object optional
     */
    private $cardDetails;

    public function __construct(array $data = null)
    {
        $this->invoiceDetails = new InvoiceDetails();
        $this->cardDetails = new CardDetails();

        if ($data) {
            $this->fill($data);
        }
    }

    public function fill(array $data): void
    {
        $this->paymentType = $data['paymentType'] ?? "";
        $this->paymentMethod = $data['paymentMethod'] ?? "";
        if (isset($data['invoiceDetails'])) {
            $this->invoiceDetails->fill((array) $data['invoiceDetails']);
        }
        if (isset($data['cardDetails'])) {
            $this->cardDetails->fill((array) $data['cardDetails']);
        }
    }

    public function getBody(): ?array
    {
        $body = [];
        if (!empty($this->paymentType)) {
            $body['paymentType'] = $this->paymentType;
        }
        if (!empty($this->paymentMethod)) {
            $body['paymentMethod'] = $this->paymentMethod;
        }
        if (isset($this->invoiceDetails) && ($_ = $this->invoiceDetails->getBody()) !== null) {
            $body['invoiceDetails'] = $_;
        }
        if (isset($this->cardDetails) && ($_ = $this->cardDetails->getBody()) !== null) {
            $body['cardDetails'] = $_;
        }

        return (!empty($body)) ? $body : null;
    }

    public function getPaymentType(): string
    {
        return $this->paymentType;
    }

    public function getPaymentMethod(): string
    {
        return $this->paymentMethod;
    }

    public function getInvoiceDetails(): InvoiceDetails
    {
        return $this->invoiceDetails;
    }

    public function getCardDetails(): CardDetails
    {
        return $this->cardDetails;
    }

    public function setPaymentType(string $paymentType): void
    {
        $this->paymentType = $paymentType;
    }

    public function setPaymentMethod(string $paymentMethod): void
    {
        $this->paymentMethod = $paymentMethod;
    }

    public function setInvoiceDetails(InvoiceDetails $invoiceDetails): void
    {
        $this->invoiceDetails = $invoiceDetails;
    }

    public function setCardDetails(CardDetails $cardDetails): void
    {
        $this->cardDetails = $cardDetails;
    }
}
