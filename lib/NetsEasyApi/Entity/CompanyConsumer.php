<?php declare(strict_types=1);

namespace Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity;

use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\Person;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\Element;

class CompanyConsumer extends Element
{
    /*
     * name string optional
     * The name of the company.
     */

    private $name = "";

    /*
     * contact object optional
     * The name of a natural person.
     */
    private $contact;

    public function __construct(array $data = null)
    {
        $this->contact = new Person();
        if ($data) {
            $this->fill($data);
        }
    }

    public function fill(array $data): void
    {
        $this->name = $data['name'] ?? "";
        if (isset($data['contact'])) {
            $this->contact->fill((array) $data['contact']);
        }
    }

    public function getBody(): ?array
    {
        if (!empty($this->name)) {
            $body['name'] = $this->name;
        }
        if (isset($this->contact) && ($_ = $this->contact->getBody()) !== null) {
            $body['contact'] = $_;
        }

        return (!empty($body)) ? $body : null;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getContact(): Person
    {
        return $this->contact;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function setContact(Person $contact): void
    {
        $this->contact = $contact;
    }
}
