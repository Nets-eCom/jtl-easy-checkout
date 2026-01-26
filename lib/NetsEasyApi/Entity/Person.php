<?php declare(strict_types=1);

namespace Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity;

use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\Element;

class Person extends Element
{
    /*
     * firstName string optional
     * The first name (also known as given name).
     */

    private $firstName = "";

    /*
     * lastName string optional
     * The last name (also known as surname/family name).
     */
    private $lastName = "";

    public function __construct(array $data = null)
    {
        if ($data) {
            $this->fill($data);
        }
    }

    public function fill(array $data): void
    {
        $this->firstName = $data['firstName'] ?? "";
        $this->lastName = $data['lastName'] ?? "";
    }

    public function getBody(): ?array
    {
        if (!empty($this->firstName)) {
            $body['firstName'] = $this->firstName;
        }

        if (!empty($this->lastName)) {
            $body['lastName'] = $this->lastName;
        }

        return (!empty($body)) ? $body : null;
    }

    public function getFirstName(): string
    {
        return $this->firstName;
    }

    public function getLastName(): string
    {
        return $this->lastName;
    }

    public function setFirstName(string $firstName): void
    {
        $this->firstName = $firstName;
    }

    public function setLastName(string $lastName): void
    {
        $this->lastName = $lastName;
    }
}
