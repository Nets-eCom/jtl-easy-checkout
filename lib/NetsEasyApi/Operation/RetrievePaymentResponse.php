<?php declare(strict_types=1);

namespace Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Operation;

use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\ThePayment;

class RetrievePaymentResponse extends Response
{

    /**
     * payment object optional
     * Contains all information about a payment.
     * @var ThePayment
     */
    private ThePayment $payment;

    public function __construct(array $data = null)
    {
        $this->payment = new ThePayment();

        if ($data) {
            $this->fill($data);
        }
    }

    public function fill(array $data): void
    {
        if (isset($data['payment'])) {
            $this->payment->fill((array) $data['payment']);
        }
    }

    public function getBody(): ?array
    {
        $body = [];
        if (isset($this->payment) && ($_ = $this->payment->getBody()) !== null) {
            $body['payment'] = $_;
        }

        return (!empty($body)) ? $body : null;
    }

    public function getPayment(): ThePayment
    {
        return $this->payment;
    }

    public function setPayment(ThePayment $payment): void
    {
        $this->payment = $payment;
    }
}
