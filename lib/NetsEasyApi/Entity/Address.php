<?php declare(strict_types=1);

namespace Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity;

use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\Element;

class Address extends Element
{
    /*
     * addressLine1 string optional
     * The primary address line.
     */

    private $addressLine1 = "";

    /*
     * addressLine2 string optional
     * An additional address line.
     */
    private $addressLine2 = "";

    /*
     * postalCode string optional
     * The postal code.
     */
    private $postalCode = "";

    /*
     * city string optional
     * The city.
     */
    private $city = "";

    /*
     * country string optional
     * A three-letter country code (ISO 3166-1), for example GBR. See also the
     * list of supported languages.
     */
    private $country = "";

    public function __construct(array $data = null)
    {
        if ($data) {
            $this->fill($data);
        }
    }

    public function fill(array $data): void
    {
        $this->addressLine1 = $data['addressLine1'] ?? "";
        $this->addressLine2 = $data['addressLine2'] ?? "";
        $this->postalCode = $data['postalCode'] ?? "";
        $this->city = $data['city'] ?? "";
        $this->country = $data['country'] ?? "";
    }

    public function getBody(): ?array
    {
        if (!empty($this->addressLine1)) {
            $body['addressLine1'] = $this->addressLine1;
        }
        if (!empty($this->addressLine2)) {
            $body['addressLine2'] = $this->addressLine2;
        }
        if (!empty($this->postalCode)) {
            $body['postalCode'] = $this->postalCode;
        }
        if (!empty($this->city)) {
            $body['city'] = $this->city;
        }
        if (!empty($this->country)) {
            $body['country'] = $this->country;
        }

        return (!empty($body)) ? $body : null;
    }

    public function getAddressLine1(): string
    {
        return $this->addressLine1;
    }

    public function getAddressLine2(): string
    {
        return $this->addressLine2;
    }

    public function getPostalCode(): string
    {
        return $this->postalCode;
    }

    public function getCity(): string
    {
        return $this->city;
    }

    public function getCountry(): string
    {
        return $this->country;
    }

    public function setAddressLine1(string $addressLine1): void
    {
        $this->addressLine1 = $addressLine1;
    }

    public function setAddressLine2(string $addressLine2): void
    {
        $this->addressLine2 = $addressLine2;
    }

    public function setPostalCode(string $postalCode): void
    {
        $this->postalCode = $postalCode;
    }

    public function setCity(string $city): void
    {
        $this->city = $city;
    }

    public function setCountry(string $country): void
    {
        $this->country = $country;
    }
}
