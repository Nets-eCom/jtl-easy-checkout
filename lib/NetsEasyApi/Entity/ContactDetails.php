<?php declare(strict_types=1);

namespace Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity;

use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\Person;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\PhoneNumber;

class ContactDetails extends Person
{
    /*
     * email string optional
     * The email address.
     */

    private $email = "";

    /*
     * phoneNumber object optional
     * An international phone number.
     */
    private $phoneNumber;

    public function __construct(array $data = null)
    {
        parent::__construct($data);
        $this->phoneNumber = new PhoneNumber();

        if ($data) {
            $this->fill($data);
        }
    }

    public function fill(array $data): void
    {
        parent::fill($data);
        $this->email = $data['email'] ?? "";
        if (isset($data['phoneNumber'])) {
            $this->phoneNumber->fill((array) $data['phoneNumber']);
        }
    }

    public function getBody(): ?array
    {
        $body = parent::getBody() ?? [];
        if (!empty($this->email)) {
            $body['email'] = $this->email;
        }
        if (isset($this->phoneNumber) && ($_ = $this->phoneNumber->getBody()) !== null) {
            $body['phoneNumber'] = $_;
        }
        return (!empty($body)) ? $body : null;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getPhoneNumber(): PhoneNumber
    {
        return $this->phoneNumber;
    }

    public function setEmail(string $email): void
    {
        $this->email = $email;
    }

    public function setPhoneNumber(PhoneNumber $phoneNumber): void
    {
        $this->phoneNumber = $phoneNumber;
    }
}
