<?php declare(strict_types=1);

namespace Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity;

use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\Address;

class AddressDetails extends Address
{
    /*
     * receiverLine string optional
     */

    private $receiverLine = "";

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
        $this->receiverLine = $data['receiverLine'] ?? "";
    }

    public function getBody(): ?array
    {
        $body = parent::getBody();
        if (!empty($this->receiverLine)) {
            $body['receiverLine'] = $this->receiverLine;
        }

        return (!empty($body)) ? $body : null;
    }

    public function getReceiverLine(): string
    {
        return $this->receiverLine;
    }

    public function setReceiverLine(string $receiverLine): void
    {
        $this->receiverLine = $receiverLine;
    }
}
