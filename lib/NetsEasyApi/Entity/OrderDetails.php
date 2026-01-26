<?php declare(strict_types=1);

namespace Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity;

use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\Element;

class OrderDetails extends Element
{
    /*
     * amount integer (int32) required
     * The total amount of the order, for example 10000.
     */

    private $amount = 0;

    /*
     * currency string required
     * The currency of the payment, for example 'SEK'.
     */
    private $currency = "";

    /*
     * reference string optional
     * The reference to recognize this order. Usually a number sequence provided when creating or updating the payment.
     */
    private $reference = "";

    public function __construct(array $data = null)
    {
        if ($data) {
            $this->fill($data);
        }
    }

    public function fill(array $data): void
    {
        $this->amount = $data['amount'] ?? 0;
        $this->currency = $data['currency'] ?? "";
        $this->reference = $data['reference'] ?? "";
    }

    public function getBody(): ?array
    {
        $body = [];
        $body['amount'] = $this->amount;
        if (!empty($this->currency)) {
            $body['currency'] = $this->currency;
        }
        if (!empty($this->reference)) {
            $body['reference'] = $this->reference;
        }

        return (!empty($body)) ? $body : null;
    }

    public function getAmount(): float
    {
        return $this->amount / 100;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    public function getReference(): string
    {
        return $this->reference;
    }

    public function setAmount($amount): void
    {
        $this->amount = $this->setFloatAmount($amount);
    }

    public function setCurrency(string $currency): void
    {
        $this->currency = $currency;
    }

    public function setReference(string $reference): void
    {
        $this->reference = $reference;
    }
}
