<?php declare(strict_types=1);

namespace Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Operation;

use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Operation\Response;

class CreatePaymentResponse extends Response
{
    /*
     * paymentId string required
     * The identifier (UUID) of the newly created payment object. Use this identifier in subsequent request when referring to the new payment.
     */

    private $paymentId;

    /*
     * hostedPaymentPageUrl string optional
     * The URL your website should redirect to if using a hosted pre-built checkout page.
     */
    private $hostedPaymentPageUrl = "";

    public function __construct(array $data = null)
    {
        if ($data) {
            $this->fill($data);
        }
    }

    public function fill(array $data): void
    {
        $this->paymentId = $data['paymentId'] ?? "";
        $this->hostedPaymentPageUrl = $data['hostedPaymentPageUrl'] ?? "";
    }

    public function getBody(): ?array
    {
        $body = [];
        if (isset($this->paymentId)) {
            $body['paymentId'] = $this->paymentId;
        }
        if (!empty($this->hostedPaymentPageUrl)) {
            $body['hostedPaymentPageUrl'] = $this->hostedPaymentPageUrl;
        }

        return (!empty($body)) ? $body : null;
    }

    public function getPaymentId(): string
    {
        return $this->paymentId;
    }

    public function getHostedPaymentPageUrl(): string
    {
        return $this->hostedPaymentPageUrl;
    }

    public function setPaymentId(string $paymentId): void
    {
        $this->paymentId = $paymentId;
    }

    public function setHostedPaymentPageUrl(string $hostedPaymentPageUrl): void
    {
        $this->hostedPaymentPageUrl = $hostedPaymentPageUrl;
    }
}
