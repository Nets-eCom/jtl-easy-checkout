<?php declare(strict_types=1);

namespace Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity;

use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\Element;

class CheckoutParameters extends Element
{
    /*
     * url string optional
     * The URL to the hosted or embedded checkout page.
     */

    private $url = "";

    /*
     * cancelUrl string optional
     * The URL to the page responsible for handling a canceled checkout.
     */
    private $cancelUrl = "";

    public function __construct(array $data = null)
    {
        if ($data) {
            $this->fill($data);
        }
    }

    public function fill(array $data): void
    {
        $this->url = $data['url'] ?? "";
        $this->cancelUrl = $data['cancelUrl'] ?? "";
    }

    public function getBody(): ?array
    {
        $body = [];
        if (!empty($this->url)) {
            $body['url'] = $this->url;
        }
        if (!empty($this->cancelUrl)) {
            $body['cancelUrl'] = $this->cancelUrl;
        }

        return (!empty($body)) ? $body : null;
    }
}
