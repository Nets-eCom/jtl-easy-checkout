<?php declare(strict_types=1);

namespace Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity;

use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\Element;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\Webhook;

class Notification extends Element
{
    /*
     * webHooks array optional
     * The list of webhooks. The maximum number of webhooks is 32.
     */

    private $webHooks;

    public function __construct(array $data = null)
    {
        $this->webHooks = [];

        if ($data) {
            $this->fill($data);
        }
    }

    public function fill(array $data): void
    {
        if (!empty($data['webHooks'])) {
            foreach ($data['webHooks'] as $element) {
                $this->webHooks[] = new Webhook((array) $element);
            }
        }
    }

    public function getBody(): ?array
    {
        $body = [];
        foreach ($this->webHooks as $element) {
            if (($_ = $element->getBody()) !== null) {
                $body['webHooks'][] = $_;
            }
        }

        return (!empty($body)) ? $body : null;
    }

    public function getWebhooks(): array
    {
        return $this->webHooks;
    }

    public function setWebhooks(array $webHooks): void
    {
        $this->webHooks = $webHooks;
    }

    public function addWebhook(Webhook $webHook): void
    {
        $this->webHooks[] = $webHook;
    }
}
