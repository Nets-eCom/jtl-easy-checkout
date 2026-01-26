<?php declare(strict_types=1);

namespace Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity;

use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\Element;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\OrderItem;

class PaymentMethodDetails extends Element
{
    /*
     * name string optional
     * The name of the payment method. Possible values are: 'easy-invoice'.
     */

    private $name = "";

    /*
     * fee object optional
     * Represents a line of a customer order. An order item refers to a product
     * that the customer has bought. A product can be anything from a physical
     * product to an online subscription or shipping.
     */
    private $fee;

    public function __construct(array $data = null)
    {
        $this->fee = new OrderItem();

        if ($data) {
            $this->fill($data);
        }
    }

    public function fill(array $data): void
    {
        $this->name = $data['name'] ?? "";
        if (isset($data['fee'])) {
            $this->fee->fill((array) $data['fee']);
        }
    }

    public function getBody(): ?array
    {
        $body = [];
        if (!empty($this->name)) {
            $body['name'] = $this->name;
        }
        if (($_ = $this->fee->getBody()) !== null) {
            $body['fee'] = $_;
        }

        return (!empty($body)) ? $body : null;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getFee(): OrderItem
    {
        return $this->fee;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function setFee(OrderItem $fee): void
    {
        $this->fee = $fee;
    }
}
