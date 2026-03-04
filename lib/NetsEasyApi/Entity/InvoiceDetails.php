<?php declare(strict_types=1);

namespace Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity;

use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\Element;

class InvoiceDetails extends Element
{
    /*
     * invoiceNumber string optional
     */

    private $invoiceNumber = "";

    /*
     * ocr string optional
     * A reference number.
     */
    private $ocr = "";

    /*
     * pdfLink string optional
     */
    private $pdfLink = "";

    /*
     * dueDate string (date-time) optional
     */
    private $dueDate = "";

    /*
     * link string optional
     * The URL of an invoice that is publicly accessible.
     */
    private $link = "";

    public function __construct(array $data = null)
    {
        if ($data) {
            $this->fill($data);
        }
    }

    public function fill(array $data): void
    {
        $this->invoiceNumber = $data['invoiceNumber'] ?? "";
        $this->ocr = $data['ocr'] ?? "";
        $this->pdfLink = $data['pdfLink'] ?? "";
        $this->dueDate = $data['dueDate'] ?? "";
        $this->link = $data['link'] ?? "";
    }

    public function getBody(): ?array
    {
        $body = [];
        if (isset($this->invoiceNumber)) {
            $body['invoiceNumber'] = $this->invoiceNumber;
        }
        if (isset($this->ocr)) {
            $body['ocr'] = $this->ocr;
        }
        if (isset($this->pdfLink)) {
            $body['pdfLink'] = $this->pdfLink;
        }
        if (isset($this->dueDate)) {
            $body['dueDate'] = $this->dueDate;
        }
        if (isset($this->link)) {
            $body['link'] = $this->link;
        }
        return (!empty($body)) ? $body : null;
    }

    public function getInvoiceNumber(): string
    {
        return $this->invoiceNumber;
    }

    public function getOcr(): string
    {
        return $this->ocr;
    }

    public function getPdfLink(): string
    {
        return $this->pdfLink;
    }

    public function getDueDate(): string
    {
        return $this->dueDate;
    }

    public function getLink(): string
    {
        return $this->link;
    }

    public function setInvoiceNumber(string $invoiceNumber): void
    {
        $this->invoiceNumber = $invoiceNumber;
    }

    public function setOcr(string $ocr): void
    {
        $this->ocr = $ocr;
    }

    public function setPdfLink(string $pdfLink): void
    {
        $this->pdfLink = $pdfLink;
    }

    public function setDueDate(string $dueDate): void
    {
        $this->dueDate = $dueDate;
    }

    public function setLink(string $link): void
    {
        $this->link = $link;
    }
}
