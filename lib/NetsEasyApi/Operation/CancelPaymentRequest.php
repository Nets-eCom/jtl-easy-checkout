<?php declare(strict_types=1);

namespace Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Operation;

use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Operation\Request;

class CancelPaymentRequest extends Request
{

    protected $path = "/payments/%s/cancels";
    protected $method = "POST";

    /*
     * amount integer (int32) optional
     * The amount to be canceled.
     */
    private $amount;

    public function __construct($paymentId)
    {
        $this->params[] = $paymentId;
        $this->fill([]);
    }

    public function fill(array $data): void
    {
        $this->amount = $data['amount'] ?? 0;
    }

    public function getBody(): ?array
    {
        $body = [];
        if (isset($this->amount)) {
            $body['amount'] = $this->amount;
        }

        return (!empty($body)) ? $body : null;
    }

    public function getAmount(): float
    {
        return $this->amount / 100;
    }

    public function setAmount($amount): void
    {
        $this->amount = (int) (is_float($amount) ? $this->setFloatAmount($amount) : $amount);
    }

    public function getShortName()
    {
        return "CancelPaymentRequest";
    }
}
