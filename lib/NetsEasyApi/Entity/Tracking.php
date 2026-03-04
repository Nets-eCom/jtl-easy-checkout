<?php declare(strict_types=1);

namespace Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity;

use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\Element;

class Tracking extends Element
{
    /*
     * trackingNumber string optional
     */

    private $trackingNumber = "";

    /*
     * provider string optional
     */
    private $provider = "";

    public function __construct(array $data = null)
    {
        if ($data) {
            $this->fill($data);
        }
    }

    public function fill(array $data): void
    {
        $this->trackingNumber = $data['trackingNumber'] ?? "";
        $this->provider = $data['provider'] ?? "";
    }

    public function getBody(): ?array
    {
        $body = [];
        if (isset($this->trackingNumber)) {
            $body['trackingNumber'] = $this->trackingNumber;
        }
        if (isset($this->provider)) {
            $body['provider'] = $this->provider;
        }

        return (!empty($body)) ? $body : null;
    }

    public function getTrackingNumber(): string
    {
        return $this->trackingNumber;
    }

    public function getProvider(): string
    {
        return $this->provider;
    }

    public function setTrackingNumber(string $trackingNumber): void
    {
        $this->trackingNumber = $trackingNumber;
    }

    public function setProvider(string $provider): void
    {
        $this->provider = $provider;
    }
}
