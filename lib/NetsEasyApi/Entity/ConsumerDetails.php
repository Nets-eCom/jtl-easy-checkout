<?php declare(strict_types=1);

namespace Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity;

use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\Element;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\AddressDetails;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\Company;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\PrivatePerson;

class ConsumerDetails extends Element
{
    /*
     * shippingAddress object optional
     */

    private $shippingAddress;

    /*
     * company object optional
     */
    private $company;

    /*
     * privatePerson object optional
     */
    private $privatePerson;

    /*
     * billingAddress object optional
     */
    private $billingAddress;

    public function __construct(array $data = null)
    {
        $this->shippingAddress = new AddressDetails();
        $this->company = new Company();
        $this->privatePerson = new PrivatePerson();
        $this->billingAddress = new AddressDetails();

        if ($data) {
            $this->fill($data);
        }
    }

    public function fill(array $data): void
    {
        if (isset($data['shippingAddress'])) {
            $this->shippingAddress->fill((array) $data['shippingAddress']);
        }
        if (isset($data['company'])) {
            $this->company->fill((array) $data['company']);
        }
        if (isset($data['privatePerson'])) {
            $this->privatePerson->fill((array) $data['privatePerson']);
        }
        if (isset($data['billingAddress'])) {
            $this->billingAddress->fill((array) $data['billingAddress']);
        }
    }

    public function getBody(): ?array
    {
        $body = [];
        if (isset($this->shippingAddress) && ($_ = $this->shippingAddress->getBody()) !== null) {
            $body['shippingAddress'] = $_;
        }
        if (isset($this->company) && ($_ = $this->company->getBody()) !== null) {
            $body['company'] = $_;
        }
        if (isset($this->privatePerson) && ($_ = $this->privatePerson->getBody()) !== null) {
            $body['privatePerson'] = $_;
        }
        if (isset($this->billingAddress) && ($_ = $this->billingAddress->getBody()) !== null) {
            $body['billingAddress'] = $_;
        }

        return (!empty($body)) ? $body : null;
    }

    public function getShippingAddress(): AddressDetails
    {
        return $this->shippingAddress;
    }

    public function getCompany(): Company
    {
        return $this->company;
    }

    public function getPrivatePerson(): PrivatePerson
    {
        return $this->privatePerson;
    }

    public function getBillingAddress(): AddressDetails
    {
        return $this->billingAddress;
    }

    public function setShippingAddress(AddressDetails $shippingAddress): void
    {
        $this->shippingAddress = $shippingAddress;
    }

    public function setCompany(Company $company): void
    {
        $this->company = $company;
    }

    public function setPrivatePerson(PrivatePerson $privatePerson): void
    {
        $this->privatePerson = $privatePerson;
    }

    public function setBillingAddress(AddressDetails $billingAddress): void
    {
        $this->billingAddress = $billingAddress;
    }
}
