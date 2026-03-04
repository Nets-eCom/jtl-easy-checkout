<?php declare(strict_types=1);

namespace Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Operation;

use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Operation\Request;

class UpdateReferenceInformationRequest extends Request
{

    protected $path = "/payments/%s/referenceinformation";
    protected $method = "PUT";

    /*
     * checkoutUrl string optional
     */
    private $checkoutUrl = "";

    /*
     * reference string required
     */
    private $reference = "";

    public function __construct($paymentId)
    {
        $this->params[] = $paymentId;
        $this->fill([]);
    }

    public function fill(array $data): void
    {
        $this->checkoutUrl = $data['checkoutUrl'] ?? "";
        $this->reference = $data['reference'] ?? "";
    }

    public function getBody(): ?array
    {
        $body = [];
        if (!empty($this->checkoutUrl)) {
            $body['checkoutUrl'] = $this->checkoutUrl;
        }
        if (!empty($this->reference)) {
            $body['reference'] = $this->reference;
        }
        return (!empty($body)) ? $body : null;
    }

    public function getCheckoutUrl(): string
    {
        return $this->checkoutUrl;
    }

    public function getReference(): string
    {
        return $this->reference;
    }

    public function setCheckoutUrl(string $checkoutUrl): void
    {
        $this->checkoutUrl = $checkoutUrl;
    }

    public function setReference(string $reference): void
    {
        $this->reference = $reference;
    }

    public function getShortName()
    {
        return "UpdateReferenceInformationRequest";
    }
}
