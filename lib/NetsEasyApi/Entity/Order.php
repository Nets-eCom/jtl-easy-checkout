<?php declare(strict_types=1);

namespace Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity;

use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\Element;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\OrderItem;

class Order extends Element
{
    /*
     * items array required
     * A list of order items. At least one item must be specified.
     */

    private $items;

    /*
     * amount integer (int32) required
     * The total amount of the order including VAT, if any. (Sum of all
     * grossTotalAmounts in the order.)
     */
    private $amount = 0;

    /*
     * currency string required
     * The currency of the payment, for example 'SEK'.
     */
    private $currency = "";

    /*
     * reference string optional
     * A reference to recognize this order. Usually a number sequence (order
     * number). PLEASE NOTE: this parameter becomes REQUIRED if the payment
     * method is invoice (AfterPay).
     */
    private $reference = "";

    public function __construct(array $data = null)
    {
        $this->items = [];

        if ($data) {
            $this->fill($data);
        }
    }

    public function fill(array $data): void
    {
        if (!empty($data['items'])) {
            foreach ($data['items'] as $item) {
                $this->items[] = new OrderItem((array) $item);
            }
        }
        $this->amount = $data['amount'] ?? 0;
        $this->currency = $data['currency'] ?? "";
        $this->reference = $data['reference'] ?? "";
    }

    public function getBody(): ?array
    {
        $body = [];
        foreach ($this->items as $element) {
            if (($_ = $element->getBody()) !== null) {
                $body['items'][] = $_;
            }
        }
        $body['amount'] = $this->amount;
        if (!empty($this->currency)) {
            $body['currency'] = $this->currency;
        }
        if (!empty($this->reference)) {
            $body['reference'] = $this->reference;
        }

        return (!empty($body)) ? $body : null;
    }

    public function getItems(): array
    {
        return $this->items;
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

    public function setItems(array $items): void
    {
        $this->items = $items;
    }

    public function addItem(OrderItem $item): void
    {
        $this->items[] = $item;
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
