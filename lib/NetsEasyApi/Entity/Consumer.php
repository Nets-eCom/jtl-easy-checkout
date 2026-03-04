<?php declare(strict_types=1);

namespace Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity;

use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\Element;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\Address;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\PhoneNumber;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\Person;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\CompanyConsumer;

class Consumer extends Element
{
    /*
     * reference string optional
     */

    private $reference = "";

    /*
     * email string optional
     * The email address.
     */
    private $email = "";

    /*
     * shippingAddress object optional
     * The address of a customer (private or business).
     */
    private $shippingAddress;

    /*
     * phoneNumber object optional
     * An international phone number.
     */
    private $phoneNumber;

    /*
     * privatePerson object optional
     * The name of a natural person.
     */
    private $privatePerson;

    /*
     * company object optional
     * A business consumer.
     */
    private $company;

    public function __construct(array $data = null)
    {
        $this->shippingAddress = new Address();
        $this->phoneNumber = new PhoneNumber();
        $this->privatePerson = new Person();
        $this->company = new CompanyConsumer();

        if ($data) {
            $this->fill($data);
        }
    }

    public function fill(array $data): void
    {
        $this->reference = $data['reference'] ?? "";
        $this->email = $data['email'] ?? "";
        if (isset($data['shippingAddress'])) {
            $this->shippingAddress->fill((array) $data['shippingAddress']);
        }
        if (isset($data['phoneNumber'])) {
            $this->phoneNumber->fill((array) $data['phoneNumber']);
        }
        if (isset($data['privatePerson'])) {
            $this->privatePerson->fill((array) $data['privatePerson']);
        }
        if (isset($data['company'])) {
            $this->company->fill((array) $data['company']);
        }
    }

    public function getBody(): ?array
    {
        $body = [];
        if (!empty($this->reference)) {
            $body['reference'] = $this->reference;
        }
        if (!empty($this->email)) {
            $body['email'] = $this->email;
        }
        if (isset($this->shippingAddress) && ($_ = $this->shippingAddress->getBody()) !== null) {
            $body['shippingAddress'] = $_;
        }
        if (isset($this->phoneNumber) && ($_ = $this->phoneNumber->getBody()) !== null) {
            $body['phoneNumber'] = $_;
        }
        if (isset($this->privatePerson) && ($_ = $this->privatePerson->getBody()) !== null) {
            $body['privatePerson'] = $_;
        }
        if (isset($this->company) && ($_ = $this->company->getBody()) !== null) {
            $body['company'] = $_;
        }

        return (!empty($body)) ? $body : null;
    }

    public function getReference(): string
    {
        return $this->reference;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getShippingAddress(): Address
    {
        return $this->shippingAddress;
    }

    public function getPhoneNumber(): PhoneNumber
    {
        return $this->phoneNumber;
    }

    public function getPrivatePerson(): Person
    {
        return $this->privatePerson;
    }

    public function getCompany(): CompanyConsumer
    {
        return $this->company;
    }

    public function setReference(string $reference): void
    {
        $this->reference = $reference;
    }

    public function setEmail(string $email): void
    {
        $this->email = $email;
    }

    public function setShippingAddress(Address $shippingAddress): void
    {
        $this->shippingAddress = $shippingAddress;
    }

    public function setPhoneNumber(PhoneNumber $phoneNumber): void
    {
        $this->phoneNumber = $phoneNumber;
    }

    public function setPrivatePerson(Person $privatePerson): void
    {
        $this->privatePerson = $privatePerson;
    }

    public function setCompany(CompanyConsumer $company): void
    {
        $this->company = $company;
    }
}
