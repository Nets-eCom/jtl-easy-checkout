<?php declare(strict_types=1);

namespace Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity;

class DisplayOptions extends Element
{
    /*
     * showMerchantName boolean optional
     * If set to true, displays the merchant name above the checkout.
     * Default value is true when using a HostedPaymentPage.
     */

    private $showMerchantName = false;

    /*
     * showOrderSummary boolean optional
     * If set to true, displays the order summary above the checkout.
     * Default value is true when using a HostedPaymentPage.
     */
    private $showOrderSummary = true;

    public function __construct(array $data = null)
    {
        if ($data) {
            $this->fill($data);
        }
    }

    public function fill(array $data): void
    {
        $this->showMerchantName = $data['showMerchantName'] ?? false;
        $this->showOrderSummary = $data['showOrderSummary'] ?? true;
    }

    public function getBody(): ?array
    {
        $body['showMerchantName'] = $this->showMerchantName;
        $body['showOrderSummary'] = $this->showOrderSummary;

        return (!empty($body)) ? $body : null;
    }

    public function getShowMerchantName(): bool
    {
        return $this->showMerchantName;
    }

    public function getShowOrderSummary(): bool
    {
        return $this->showOrderSummary;
    }

    public function setShowMerchantName(bool $showMerchantName): void
    {
        $this->showMerchantName = $showMerchantName;
    }

    public function setShowOrderSummary(bool $showOrderSummary): void
    {
        $this->showOrderSummary = $showOrderSummary;
    }
}
