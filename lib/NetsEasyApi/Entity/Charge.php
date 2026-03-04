<?php declare(strict_types=1);

namespace Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity;

use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\Element;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\OrderItem;

class Charge extends Element
{
    /*
     * chargeId string (uuid) optional
     * A unique identifier of this refund.
     */

    private $chargeId = "";

    /*
     * amount integer (int32) optional
     * The total amount of the refund.
     */
    private $amount = 0;

    /*
     * created string (date-time) optional
     * The date and time when the refund was last updated.
     */
    private $created = "";

    /*
     * orderItems array optional
     * The list of returned and canceled order items that are associated with the refund. At least one order item is required.
     */
    private $orderItems;

    public function __construct(array $data = null)
    {
        $this->orderItems = [];

        if ($data) {
            $this->fill($data);
        }
    }

    public function fill(array $data): void
    {
        $this->chargeId = $data['chargeId'] ?? "";
        $this->amount = $data['amount'] ?? 0;
        $this->created = $data['created'] ?? "";
        if (!empty($data['orderItems'])) {
            foreach ($data['orderItems'] as $element) {
                $this->orderItems[] = new OrderItem((array) $element);
            }
        }
    }

    public function getBody(): ?array
    {
        $body = [];
        if (!empty($this->chargeId)) {
            $body['chargeId'] = $this->chargeId;
        }
        $body['amount'] = $this->amount;
        if (!empty($this->created)) {
            $body['created'] = $this->created;
        }
        foreach ($this->orderItems as $element) {
            if (($_ = $element->getBody()) !== null) {
                $body['orderItems'][] = $_;
            }
        }

        return (!empty($body)) ? $body : null;
    }

    public function getId(): string
    {
        return $this->chargeId;
    }

    public function getChargeId(): string
    {
        return $this->chargeId;
    }

    public function getAmount(): float
    {
        return $this->amount / 100;
    }

    public function getCreated(): string
    {
        return $this->created;
    }

    public function getOrderItems(): array
    {
        return $this->orderItems;
    }

    public function setChargeId(string $chargeId): void
    {
        $this->chargeId = $chargeId;
    }

    public function setAmount($amount): void
    {
        $this->amount = $this->setFloatAmount($amount);
    }

    public function setCreated(string $created): void
    {
        $this->created = $created;
    }

    public function setOrderItems(array $orderItems): void
    {
        $this->orderItems = $orderItems;
    }

    public function addOrderItem(OrderItem $orderItem): void
    {
        $this->orderItems[] = $orderItem;
    }
}
