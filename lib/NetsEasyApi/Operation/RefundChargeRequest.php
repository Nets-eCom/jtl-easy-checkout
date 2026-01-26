<?php declare(strict_types=1);

namespace Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Operation;

use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Operation\Request;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\OrderItem;

class RefundChargeRequest extends Request
{

    protected $path = "/charges/%s/refunds";
    protected $method = "POST";
    protected $idempotence = true;

    /*
     * amount integer (int32) required
     * The amount to be charged.
     */
    private $amount;

    /*
     * orderItems array optional
     * The order items list to charge for. Only required for partial charges.
     */
    private $orderItems;

    public function __construct($chargeId)
    {
        $this->params[] = $chargeId;
        $this->orderItems = [];
        $this->fill([]);
    }

    public function fill(array $data): void
    {
        $this->amount = $data['amount'] ?? 0;
        if (!empty($data['orderItems'])) {
            foreach ($data['orderItems'] as $element) {
                $this->orderItems[] = new OrderItem((array) $element);
            }
        } else {
            $this->orderItems = [];
        }
    }

    public function getBody(): ?array
    {
        $body = [];
        $body['amount'] = $this->amount;
        foreach ($this->orderItems as $element) {
            if (($_ = $element->getBody()) !== null) {
                $body['orderItems'][] = $_;
            }
        }
        return (!empty($body)) ? $body : null;
    }

    public function getAmount(): float
    {
        return $this->amount / 100;
    }

    public function getOrderItems(): array
    {
        return $this->orderItems;
    }

    public function setAmount($amount): void
    {
        $this->amount = (int) (is_float($amount) ? $this->setFloatAmount($amount) : $amount );
    }

    public function setOrderItems(array $orderItems): void
    {
        $this->orderItems = $orderItems;
    }

    public function addOrderItem(OrderItem $orderItem): void
    {
        $this->orderItems[] = $orderItem;
    }

    public function getShortName()
    {
        return "RefundChargeRequest";
    }
}
