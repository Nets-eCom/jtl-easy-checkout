<?php declare(strict_types=1);

namespace Plugin\s360_netseasy_shop5\lib;

use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\OrderItem;

/**
 * Description of OrderItemExtended
 *
 */
class OrderItemExtended extends OrderItem
{

    /**
     * quantity number (double) required
     * The quantity of the product.
     */
    public $originalQuantity;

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
        $this->originalQuantity = (float) ($data['originalQuantity'] ?? 0.0);
    }

    public function getBody(): ?array
    {
        $body = parent::getBody() ?? [];
        if (isset($this->originalQuantity)) {
            $body['originalQuantity'] = $this->originalQuantity;
        }
        return (!empty($body)) ? $body : null;
    }

    public function getOriginalQuantity(): float
    {
        return $this->originalQuantity;
    }

    public function setOriginalQuantity(float $originalQuantity): void
    {
        $this->originalQuantity = $originalQuantity;
    }
}
