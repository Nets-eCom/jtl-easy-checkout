<?php declare(strict_types=1);

namespace Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity;

use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\Element;

class CardDetails extends Element
{
    /*
     * maskedPan string optional
     * A masked version of the PAN (Primary Account Number). At maximum, only the first six and last four digits of the account number are displayed.
     */

    private $maskedPan = "";
    /*
     * expiryDate string optional
     * The four-digit expiration date of the payment card. The format should be: MMYY.
     */
    private $expiryDate = "";

    public function __construct(array $data = null)
    {
        if ($data) {
            $this->fill($data);
        }
    }

    public function fill(array $data): void
    {
        $this->maskedPan = $data['maskedPan'] ?? "";
        $this->expiryDate = $data['expiryDate'] ?? "";
    }

    public function getBody(): ?array
    {
        $body = [];
        if (!empty($this->maskedPan)) {
            $body['maskedPan'] = $this->maskedPan;
        }
        if (!empty($this->expiryDate)) {
            $body['expiryDate'] = $this->expiryDate;
        }
        return (!empty($body)) ? $body : null;
    }

    public function getMaskedPan(): string
    {
        return $this->maskedPan;
    }

    public function getExpiryDate(): string
    {
        return $this->expiryDate;
    }

    public function setMaskedPan(string $maskedPan): void
    {
        $this->maskedPan = $maskedPan;
    }

    public function setExpiryDate(string $expiryDate): void
    {
        $this->expiryDate = $expiryDate;
    }
}
