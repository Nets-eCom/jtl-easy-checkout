<?php declare(strict_types=1);

namespace Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity;

use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\Element;

class Webhook extends Element
{
    /*
     * eventName string optional
     * The name of the event you want to subscribe to. See webhooks for the
     * complete list of events.
     */

    private $eventName = "";

    /*
     * lastName string optional
     * The last name (also known as surname/family name).
     */
    private $url = "";

    /*
     * authorization string optional
     * The credentials that will be sent in the HTTP Authorization request
     * header of the callback. Must be between 8 and 32 characters long and
     * contain alphanumeric characters.
     */
    private $authorization = "";

    public function __construct(array $data = null)
    {
        if ($data) {
            $this->fill($data);
        }
    }

    public function fill(array $data): void
    {
        $this->eventName = $data['eventName'] ?? "";
        $this->url = $data['url'] ?? "";
        $this->authorization = $data['authorization'] ?? "";
    }

    public function getBody(): ?array
    {
        if (isset($this->eventName)) {
            $body['eventName'] = $this->eventName;
        }
        if (isset($this->url)) {
            $body['url'] = $this->url;
        }
        if (isset($this->authorization)) {
            $body['authorization'] = $this->authorization;
        }

        return (!empty($body)) ? $body : null;
    }

    public function getEventName(): string
    {
        return $this->eventName;
    }

    public function getUrl(): string
    {
        return $this->url;
    }

    public function getAuthorization(): string
    {
        return $this->authorization;
    }

    public function setEventName(string $eventName): void
    {
        $this->eventName = $eventName;
    }

    public function setUrl(string $url): void
    {
        $this->url = $url;
    }

    public function setAuthorization(string $authorization): void
    {
        $this->authorization = $authorization;
    }
}
