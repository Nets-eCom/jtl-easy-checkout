<?php declare(strict_types=1);

namespace Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity;

use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\OrderItem;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\Element;

class Refund extends Element
{
    /*
     * refundId string (uuid) optional
     * A unique identifier of this refund.
     */

    private $refundId = "";

    /*
     * amount integer (int32) optional
     * The total amount of the refund.
     */
    private $amount = 0;

    /*
     * state string optional
     * The current state of the refund. Possible values are: 'Pending', 'Cancelled', 'Failed', 'Completed', 'Expired'.
     */
    private $state = "";

    /*
     * lastUpdated string (date-time) optional
     * The date and time when the refund was last updated.
     */
    private $lastUpdated = "";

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
        $this->refundId = $data['refundId'] ?? "";
        $this->amount = $data['amount'] ?? "";
        $this->state = $data['state'] ?? "";
        $this->lastUpdated = $data['lastUpdated'] ?? "";
        if (!empty($data['orderItems'])) {
            foreach ($data['orderItems'] as $element) {
                $this->orderItems[] = new OrderItem((array) $element);
            }
        }
    }

    public function getBody(): ?array
    {
        $body = [];
        if (!empty($this->refundId)) {
            $body['refundId'] = $this->refundId;
        }
        $body['amount'] = $this->amount;
        if (!empty($this->state)) {
            $body['state'] = $this->state;
        }
        if (!empty($this->lastUpdated)) {
            $body['lastUpdated'] = $this->lastUpdated;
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
        return $this->refundId;
    }

    public function getRefundId(): string
    {
        return $this->refundId;
    }

    public function getAmount(): float
    {
        return $this->amount / 100;
    }

    public function getState(): string
    {
        return $this->state;
    }

    public function getLastUpdated(): string
    {
        return $this->lastUpdated;
    }

    public function getOrderItems(): array
    {
        return $this->orderItems;
    }

    public function setRefundId(string $refundId): void
    {
        $this->refundId = $refundId;
    }

    public function setAmount($amount): void
    {
        $this->amount = is_float($amount) ? $this->setFloatAmount($amount) : $amount;
    }

    public function setState(string $state): void
    {
        $this->state = $state;
    }

    public function setLastUpdated(string $lastUpdated): void
    {
        $this->lastUpdated = $lastUpdated;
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
