<?php declare(strict_types=1);

namespace Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity;

use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\Element;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\ContactDetails;

class Company extends Element
{
    /*
     * merchantReference string optional
     */

    private $merchantReference = "";

    /*
     * name string optional
     */
    private $name = "";

    private $registrationNumber = "";

    /*
     * contactDetails object
     */
    private $contactDetails;

    public function __construct(array $data = null)
    {
        $this->contactDetails = new ContactDetails();
        if ($data) {
            $this->fill($data);
        }
    }

    public function fill(array $data): void
    {
        $this->merchantReference = $data['merchantReference'] ?? "";
        $this->name = $data['name'] ?? "";
        $this->registrationNumber = $data['registrationNumber'] ?? "";
        if (isset($data['contactDetails'])) {
            $this->contactDetails->fill((array) $data['contactDetails']);
        }
    }

    public function getBody(): ?array
    {
        $body = [];
        if (!empty($this->merchantReference)) {
            $body['merchantReference'] = $this->merchantReference;
        }
        if (!empty($this->name)) {
            $body['name'] = $this->name;
        }
        if (!empty($this->registrationNumber)) {
            $body['registrationNumber'] = $this->registrationNumber;
        }
        if (!empty($this->contactDetails) && ($_ = $this->contactDetails->getBody()) !== null) {
            $body['contactDetails'] = $_;
        }

        return (!empty($body)) ? $body : null;
    }

    public function getMerchantReference(): string
    {
        return $this->merchantReference;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getRegistrationNumber(): string
    {
        return $this->registrationNumber;
    }

    public function getContactDetails(): ContactDetails
    {
        return $this->contactDetails;
    }

    public function setMerchantReference(string $merchantReference): void
    {
        $this->merchantReference = $merchantReference;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function setRegistrationNumber(string $registrationNumber): void
    {
        $this->registrationNumber = $registrationNumber;
    }

    public function setContactDetails(ContactDetails $contactDetails): void
    {
        $this->contactDetails = $contactDetails;
    }
}
