<?php declare(strict_types=1);

namespace Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity;

use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\Element;

class PaymentSummary extends Element
{
    /*
     * reservedAmount integer (int32) optional
     * The amount that has been reserved in the customer's bank account at the time of the purchase to make sure there are sufficient funds to charge the payment. See also the Create payment method.
     */

    private $reservedAmount = 0;

    /*
     * chargedAmount integer (int32) optional
     * The charged amount. See also the Charge payment method.
     */
    private $chargedAmount = 0;

    /*
     * refundedAmount integer (int32) optional
     * The amount that has been refunded. See also the Refund payment method.
     */
    private $refundedAmount = 0;

    /*
     * cancelledAmount integer (int32) optional
     * The amount that has been canceled. See also the Cancel payment method.
     */
    private $cancelledAmount = 0;

    public function __construct(array $data = null)
    {
        if ($data) {
            $this->fill($data);
        }
    }

    public function fill(array $data): void
    {
        $this->reservedAmount = $data['reservedAmount'] ?? 0;
        $this->chargedAmount = $data['chargedAmount'] ?? 0;
        $this->refundedAmount = $data['refundedAmount'] ?? 0;
        $this->cancelledAmount = $data['cancelledAmount'] ?? 0;
    }

    public function getBody(): ?array
    {
        $body = [];
        $body['reservedAmount'] = $this->reservedAmount;
        $body['chargedAmount'] = $this->chargedAmount;
        $body['refundedAmount'] = $this->refundedAmount;
        $body['cancelledAmount'] = $this->cancelledAmount;
        return (!empty($body)) ? $body : null;
    }

    public function getReservedAmount(): float
    {
        return $this->reservedAmount / 100;
    }

    public function getChargedAmount(): float
    {
        return $this->chargedAmount / 100;
    }

    public function getRefundedAmount(): float
    {
        return $this->refundedAmount / 100;
    }

    public function getCancelledAmount(): float
    {
        return $this->cancelledAmount / 100;
    }

    public function setReservedAmount($reservedAmount): void
    {
        $this->reservedAmount = is_float($reservedAmount) ? $this->setFloatAmount($reservedAmount) : $reservedAmount;
    }

    public function setChargedAmount($chargedAmount): void
    {
        $this->chargedAmount = is_float($chargedAmount) ? $this->setFloatAmount($chargedAmount) : $chargedAmount;
    }

    public function setRefundedAmount($refundedAmount): void
    {
        $this->refundedAmount = is_float($refundedAmount) ? $this->setFloatAmount($refundedAmount) : $refundedAmount;
    }

    public function setCancelledAmount($cancelledAmount): void
    {
        $this->cancelledAmount = (int) (is_float($cancelledAmount) ? $this->setFloatAmount($cancelledAmount) : $cancelledAmount);
    }

    public function isFilled(): bool {
        return $this->reservedAmount !== 0 || $this->chargedAmount !== 0 || $this->refundedAmount !== 0 || $this->cancelledAmount !== 0;
    }
}
