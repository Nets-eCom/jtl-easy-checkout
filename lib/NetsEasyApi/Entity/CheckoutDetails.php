<?php declare(strict_types=1);

namespace Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity;

use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\Element;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\Consumer;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\CheckoutAppearance;

class CheckoutDetails extends Element
{
    /*
     * url string optional
     * Specifies where the checkout will be loaded if using an embedded checkout
     *  page. See also the integrationType property.
     */

    private $url = "";

    /*
     * integrationType string optional
     * Determines whether the checkout should be embedded in your webshop or if
     * the checkout should be hosted by Nets on a separate page. Valid values
     * are: 'EmbeddedCheckout' (default) or 'HostedPaymentPage'. Please note
     * that the string values are case sensitive.If set to 'HostedPaymentPage',
     * your website should redirect the customer to the hostedPaymentPageUrl
     * provided in the response body. Using a hosted checkout page requires that
     * you specify the returnUrl property.If set to 'EmbeddedCheckout', the
     * checkout page will be embedded within an iframe on your website using the
     * Checkout JS SDK. Using an embedded checkout page requires that you also
     * specify the url property.
     */
    private $integrationType = "";

    /*
     * returnUrl string optional
     * Specifies where your customer will return after a completed payment when
     * using a hosted checkout page. See also the integrationType property.
     */
    private $returnUrl = "";

    /*
     * cancelUrl string optional
     * Specifies where your customer will return after a canceled payment when
     * using a hosted checkout page. See also the integrationType property.
     */
    private $cancelUrl = "";

    /*
     * consumer object optional
     * Contains information about the customer. If provided, this information
     * will be used for initating the consumer data of the payment object. See
     * also the property merchantHandlesConsumerData which controls what fields
     * to show on the checkout page.
     */
    private $consumer;

    /*
     * termsUrl string required
     * The URL to the terms and conditions of your webshop.
     */
    private $termsUrl = "";

    /*
     * merchantTermsUrl string optional
     * The URL to the privacy and cookie settings of your webshop.
     */
    private $merchantTermsUrl = "";

    /*
     * charge boolean optional
     * If set to true, the transaction will be charged automatically after the
     * reservation has been accepted. Default value is false if not specified.
     */
    private $charge = false;

    /*
     * merchantHandlesConsumerData boolean optional
     * Allows you to initiate the checkout with customer data so that your
     * customer only need to provide payment details. If set to true, you also
     * need to specify a consumer object (either a privatePerson or a company,
     * not both).
     */
    private $merchantHandlesConsumerData = false;

    /*
     * appearance object optional
     * Defines the appearance of the checkout page.
     */
    private $appearance;

    /*
     * countryCode string optional
     * Merchant's three-letter checkout country code (ISO 3166-1), for example GBR. See also the list of supported languages.
     */
    private $countryCode = "";

    public function __construct(array $data = null)
    {
        $this->consumer = new Consumer();
        $this->appearance = new CheckoutAppearance();
        if ($data) {
            $this->fill($data);
        }
    }

    public function fill(array $data): void
    {
        $this->url = $data['url'] ?? "";
        $this->integrationType = $data['integrationType'] ?? "";
        $this->returnUrl = $data['returnUrl'] ?? "";
        $this->cancelUrl = $data['cancelUrl'] ?? "";
        if (isset($data['consumer'])) {
            $this->consumer->fill((array) $data['consumer']);
        }
        $this->termsUrl = $data['termsUrl'] ?? "";
        $this->merchantTermsUrl = $data['merchantTermsUrl'] ?? "";
        $this->charge = $data['charge'] ?? false;
        $this->merchantHandlesConsumerData = $data['merchantHandlesConsumerData'] ?? false;
        if (isset($data['appearance'])) {
            $this->appearance->fill((array) $data['appearance']);
        }
        $this->countryCode = $data['countryCode'] ?? "";
    }

    public function getBody(): ?array
    {
        $body = [];
        if (!empty($this->url)) {
            $body['url'] = $this->url;
        }
        if (!empty($this->integrationType)) {
            $body['integrationType'] = $this->integrationType;
        }
        if (!empty($this->returnUrl)) {
            $body['returnUrl'] = $this->returnUrl;
        }
        if (!empty($this->cancelUrl)) {
            $body['cancelUrl'] = $this->cancelUrl;
        }
        if (isset($this->consumer) && ($_ = $this->consumer->getBody()) !== null) {
            $body['consumer'] = $_;
        }
        if (!empty($this->termsUrl)) {
            $body['termsUrl'] = $this->termsUrl;
        }
        if (!empty($this->merchantTermsUrl)) {
            $body['merchantTermsUrl'] = $this->merchantTermsUrl;
        }
        $body['charge'] = $this->charge;
        $body['merchantHandlesConsumerData'] = $this->merchantHandlesConsumerData;
        if (isset($this->appearance) && ($_ = $this->appearance->getBody()) !== null) {
            $body['appearance'] = $_;
        }
        if (!empty($this->countryCode)) {
            $body['countryCode'] = $this->countryCode;
        }

        return (!empty($body)) ? $body : null;
    }

    public function getUrl(): string
    {
        return $this->url;
    }

    public function getIntegrationType(): string
    {
        return $this->integrationType;
    }

    public function getReturnUrl(): string
    {
        return $this->returnUrl;
    }

    public function getCancelUrl(): string
    {
        return $this->cancelUrl;
    }

    public function getConsumer(): Consumer
    {
        return $this->consumer;
    }

    public function getTermsUrl(): string
    {
        return $this->termsUrl;
    }

    public function getMerchantTermsUrl(): string
    {
        return $this->merchantTermsUrl;
    }

    public function getCharge(): bool
    {
        return $this->charge;
    }

    public function getMerchantHandlesConsumerData(): bool
    {
        return $this->merchantHandlesConsumerData;
    }

    public function getCountryCode(): string
    {
        return $this->countryCode;
    }

    public function setUrl(string $url): void
    {
        $this->url = $url;
    }

    public function setIntegrationType(string $integrationType): void
    {
        $this->integrationType = $integrationType;
    }

    public function setReturnUrl(string $returnUrl): void
    {
        $this->returnUrl = $returnUrl;
    }

    public function setCancelUrl(string $cancelUrl): void
    {
        $this->cancelUrl = $cancelUrl;
    }

    public function setConsumer(Consumer $consumer): void
    {
        $this->consumer = $consumer;
    }

    public function setTermsUrl(string $termsUrl): void
    {
        $this->termsUrl = $termsUrl;
    }

    public function setMerchantTermsUrl(string $merchantTermsUrl): void
    {
        $this->merchantTermsUrl = $merchantTermsUrl;
    }

    public function setCharge(bool $charge): void
    {
        $this->charge = $charge;
    }

    public function setMerchantHandlesConsumerData(bool $merchantHandlesConsumerData): void
    {
        $this->merchantHandlesConsumerData = $merchantHandlesConsumerData;
    }

    public function setCountryCode($countryCode): void
    {
        $this->countryCode = $countryCode;
    }

    public function getAppearance(): CheckoutAppearance
    {
        return $this->appearance;
    }

    public function setAppearance(CheckoutAppearance $appearance): void
    {
        $this->appearance = $appearance;
    }
}
