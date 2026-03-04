<?php declare(strict_types=1);

namespace Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Operation;

use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Operation\Request;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\OrderItem;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\Tracking;

class ChargePaymentRequest extends Request
{
    protected $path = "/payments/%s/charges";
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

    /*
     * shipping object optional
     * renamed to tracking
     */
    private $shipping;

    public function __construct($paymentId)
    {
        $this->params[] = $paymentId;
        $this->orderItems = [];
        $this->shipping = new Tracking();
    }

    public function fill(array $data): void
    {
        $this->amount = $data['amount'] ?? null;
        if (!empty($data['orderItems'])) {
            foreach ($data['orderItems'] as $element) {
                $this->orderItems[] = new OrderItem((array) $element);
            }
        }
        if (isset($data['shipping'])) {
            $this->shipping->fill((array) $data['shipping']);
        }
    }

    public function getBody(): ?array
    {
        $body = [];
        if (isset($this->amount)) {
            $body['amount'] = $this->amount;
        }
        foreach ($this->orderItems as $element) {
            if (($_ = $element->getBody()) !== null) {
                $body['orderItems'][] = $_;
            }
        }
        if (isset($this->shipping) && ($_ = $this->shipping->getBody()) !== null) {
            $body['shipping'] = $_;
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

    public function getShipping(): Tracking
    {
        return $this->shipping;
    }

    public function setAmount($amount): void
    {
        $this->amount = (is_float($amount) ? $this->setFloatAmount($amount) : $amount);
    }

    public function setOrderItems(array $orderItems): void
    {
        $this->orderItems = $orderItems;
    }

    public function addOrderItem(OrderItem $orderItem): void
    {
        $this->orderItems[] = $orderItem;
    }

    public function setShipping(Tracking $tracking): void
    {
        $this->shipping = $tracking;
    }

    public function getShortName()
    {
        return "ChargePaymentRequest";
    }
}
