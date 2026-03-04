<?php declare(strict_types=1);

namespace Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity;

use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\Element;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\PaymentSummary;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\ConsumerDetails;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\PaymentDetails;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\OrderDetails;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\CheckoutParameters;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\Refund;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\Charge;

class ThePayment extends Element
{
    /*
     * paymentId string (uuid) required
     * The payment identifier (a UUID).
     */

    private $paymentId = "";

    /*
     * summary object optional
     * Summarizes the reserved, charged, refunded, and canceled amounts associated with a payment.
     */
    private $summary;

    /*
     * consumer object optional
     */
    private $consumer;

    /*
     * paymentDetails object optional
     */
    private $paymentDetails;

    /*
     * orderDetails object required
     */
    private $orderDetails;

    /*
     * checkout object required
     */
    private $checkout;

    /*
     * created string (date-time) required
     * The date and time when the payment was initiated.
     */
    private $created = "";

    /*
     * refunds array optional
     * An array of all the refunds associated with this payment.
     */
    private $refunds;

    /*
     * charges array optional
     */
    private $charges;

    /*
     * terminated string (date-time) optional
     * The date and time of termination. Only present if the payment has been terminated.
     */
    private $terminated = "";

    /** no subscriptions supported */
    public function __construct(array $data = null)
    {
        $this->summary = new PaymentSummary();
        $this->consumer = new ConsumerDetails();
        $this->paymentDetails = new PaymentDetails();
        $this->orderDetails = new OrderDetails();
        $this->checkout = new CheckoutParameters();
        $this->refunds = [];
        $this->charges = [];

        if ($data) {
            $this->fill($data);
        }
    }

    public function fill(array $data): void
    {
        $this->paymentId = $data['paymentId'] ?? "";
        if (isset($data['summary'])) {
            $this->summary->fill((array) $data['summary']);
        }
        if (isset($data['consumer'])) {
            $this->consumer->fill((array) $data['consumer']);
        }
        if (isset($data['paymentDetails'])) {
            $this->paymentDetails->fill((array) $data['paymentDetails']);
        }
        if (isset($data['orderDetails'])) {
            $this->orderDetails->fill((array) $data['orderDetails']);
        }
        if (isset($data['checkout'])) {
            $this->checkout->fill((array) $data['checkout']);
        }
        $this->created = $data['created'] ?? "";
        if (!empty($data['refunds'])) {
            foreach ($data['refunds'] as $element) {
                $this->refunds[] = new Refund((array) $element);
            }
        }
        if (!empty($data['charges'])) {
            foreach ($data['charges'] as $element) {
                $this->charges[] = new Charge((array) $element);
            }
        }
        $this->terminated = $data['terminated'] ?? "";
    }

    public function getBody(): ?array
    {
        $body = [];
        if (!empty($this->paymentId)) {
            $body['paymentId'] = $this->paymentId;
        }
        if (isset($this->summary) && ($_ = $this->summary->getBody()) !== null) {
            $body['summary'] = $_;
        }
        if (isset($this->consumer) && ($_ = $this->consumer->getBody()) !== null) {
            $body['consumer'] = $_;
        }
        if (isset($this->paymentDetails) && ($_ = $this->paymentDetails->getBody()) !== null) {
            $body['paymentDetails'] = $_;
        }
        if (isset($this->orderDetails) && ($_ = $this->orderDetails->getBody()) !== null) {
            $body['orderDetails'] = $_;
        }
        if (isset($this->checkout) && ($_ = $this->checkout->getBody()) !== null) {
            $body['checkout'] = $_;
        }
        if (!empty($this->created)) {
            $body['created'] = $this->created;
        }
        foreach ($this->refunds as $element) {
            if (($_ = $element->getBody()) !== null) {
                $body['refunds'][] = $_;
            }
        }
        foreach ($this->charges as $element) {
            if (($_ = $element->getBody()) !== null) {
                $body['charges'][] = $_;
            }
        }
        if (!empty($this->terminated)) {
            $body['terminated'] = $this->terminated;
        }

        return (!empty($body)) ? $body : null;
    }

    public function getPaymentId(): string
    {
        return $this->paymentId;
    }

    public function getSummary(): PaymentSummary
    {
        return $this->summary;
    }

    public function getConsumer(): ConsumerDetails
    {
        return $this->consumer;
    }

    public function getPaymentDetails(): PaymentDetails
    {
        return $this->paymentDetails;
    }

    public function getOrderDetails(): OrderDetails
    {
        return $this->orderDetails;
    }

    public function getCheckout(): CheckoutParameters
    {
        return $this->checkout;
    }

    public function getCreated(): string
    {
        return $this->created;
    }

    public function getRefunds(): array
    {
        return $this->refunds;
    }

    public function getCharges(): array
    {
        return $this->charges;
    }

    public function getTerminated(): string
    {
        return $this->terminated;
    }

    public function setPaymentId(string $paymentId): void
    {
        $this->paymentId = $paymentId;
    }

    public function setSummary(PaymentSummary $summary): void
    {
        $this->summary = $summary;
    }

    public function setConsumer(ConsumerDetails $consumer): void
    {
        $this->consumer = $consumer;
    }

    public function setPaymentDetails(PaymentDetails $paymentDetails): void
    {
        $this->paymentDetails = $paymentDetails;
    }

    public function setOrderDetails(OrderDetails $orderDetails): void
    {
        $this->orderDetails = $orderDetails;
    }

    public function setCheckout(CheckoutParameters $checkout): void
    {
        $this->checkout = $checkout;
    }

    public function setCreated(string $created): void
    {
        $this->created = $created;
    }

    public function setRefunds(array $refunds): void
    {
        $this->refunds = $refunds;
    }

    public function addRefund(Refund $refund): void
    {
        $this->refunds[] = $refund;
    }

    public function setCharges(array $charges): void
    {
        $this->charges = $charges;
    }

    public function addCharge(Charge $charge): void
    {
        $this->charges[] = $charge;
    }

    public function setTerminated(string $terminated): void
    {
        $this->terminated = $terminated;
    }
}
