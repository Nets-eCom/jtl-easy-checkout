<?php declare(strict_types=1);

namespace Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity;

use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\Element;

class PhoneNumber extends Element
{
    /*
     * prefix string optional
     * The country calling code, for example 001.
     */

    private $prefix = "";

    /*
     * number string optional
     * The phone number (without the country code prefix).
     */
    private $number = "";

    public function __construct(array $data = null)
    {
        if ($data) {
            $this->fill($data);
        }
    }

    public function fill(array $data): void
    {
        $this->prefix = $data['prefix'] ?? "";
        $this->number = $data['number'] ?? "";
    }

    public function getBody(): ?array
    {
        if (!empty($this->prefix)) {
            $body['prefix'] = $this->prefix;
        }

        if (!empty($this->number)) {
            $body['number'] = $this->number;
        }

        return (!empty($body)) ? $body : null;
    }

    public function getPrefix(): string
    {
        return $this->prefix;
    }

    public function getNumber(): string
    {
        return $this->number;
    }

    public function setPrefix(string $prefix): void
    {
        $this->prefix = $prefix;
    }

    public function setNumber(string $number): void
    {
        $this->number = $number;
    }
}
