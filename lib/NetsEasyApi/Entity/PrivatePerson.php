<?php declare(strict_types=1);

namespace Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity;

use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\ContactDetails;

class PrivatePerson extends ContactDetails
{
    /*
     * merchantReference string optional
     */

    private $merchantReference = "";

    /*
     * dateOfBirth string($date-time) optional
     */
    private $dateOfBirth = "";

    public function __construct(array $data = null)
    {
        parent::__construct($data);
        if ($data) {
            $this->fill($data);
        }
    }

    public function fill(array $data): void
    {
        parent::fill($data);
        $this->merchantReference = $data['merchantReference'] ?? "";
        $this->dateOfBirth = $data['dateOfBirth'] ?? "";
    }

    public function getBody(): ?array
    {
        $body = parent::getBody() ?? [];
        if (!empty($this->merchantReference)) {
            $body['merchantReference'] = $this->merchantReference;
        }
        if (!empty($this->dateOfBirth)) {
            $body['dateOfBirth'] = $this->dateOfBirth;
        }
        return (!empty($body)) ? $body : null;
    }

    public function getMerchantReference(): string
    {
        return $this->merchantReference;
    }

    public function getDateOfBirth(): string
    {
        return $this->dateOfBirth;
    }

    public function setMerchantReference(string $merchantReference): void
    {
        $this->merchantReference = $merchantReference;
    }

    public function setDateOfBirth(string $dateOfBirth): void
    {
        $this->dateOfBirth = $dateOfBirth;
    }
}
