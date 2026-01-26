<?php
declare(strict_types=1);
namespace Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity;

use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\Element;

class OrderItem extends Element
{
    /*
     * reference string required
     * A reference to recognize the product, usually the SKU (stock keeping
     * unit) of the product. For convenience in the case of refunds or
     * modifications of placed orders, the reference should be unique for each
     * variation of a product item (size, color, etc).
     */

    private $reference = "";

    /*
     * name string required
     * The name of the product.
     */
    private $name = "";

    /*
     * quantity number (double) required
     * The quantity of the product.
     */
    private $quantity = 0.0;

    /*
     * unit string required
     * The defined unit of measurement for the product,
     * for example pcs, liters, or kg.
     */
    private $unit = "";

    /*
     * unitPrice integer (int32) required
     * The price per unit excluding VAT.
     */
    private $unitPrice = 0;

    /*
     * taxRate integer (int32) optional
     * The tax/VAT rate (in percentage times 100). For examlpe, the value
     * 2500 corresponds to 25%. Defaults to 0 if not provided.
     */
    private $taxRate = 0;

    /*
     * taxAmount integer (int32) optional
     * The tax/VAT amount (unitPrice * quantity * taxRate / 10000).
     * Defaults to 0 if not provided. taxAmount should include the total
     * tax amount for the entire order item.
     */
    private $taxAmount = 0;

    /*
     * grossTotalAmount integer (int32) required
     * The total amount including VAT (netTotalAmount + taxAmount).
     */
    private $grossTotalAmount = 0;

    /*
     * netTotalAmount integer (int32) required
     * The total amount excluding VAT (unitPrice * quantity).
     */
    private $netTotalAmount = 0;

    public function __construct(array $data = null)
    {
        if ($data) {
            $this->fill($data);
        }
    }

    public function fill(array $data): void
    {
        $this->reference = $data['reference'] ?? "";
        $this->name = htmlspecialchars($data['name'] ?? "");
        $this->quantity = (float) $data['quantity'] ?? 0.0;
        $this->unit = $data['unit'] ?? "";
        $this->unitPrice = $data['unitPrice'] ?? 0;
        $this->taxRate = $data['taxRate'] ?? 0;
        $this->taxAmount = $data['taxAmount'] ?? 0;
        $this->grossTotalAmount = $data['grossTotalAmount'] ?? 0;
        $this->netTotalAmount = $data['netTotalAmount'] ?? 0;
    }

    public function getBody(): ?array
    {
        $body = [];
        if (!empty($this->reference)) {
            $body['reference'] = $this->reference;
        }
        if (!empty($this->name)) {
            $body['name'] = $this->name;
        }
        $body['quantity'] = $this->quantity;
        if (!empty($this->unit)) {
            $body['unit'] = $this->unit;
        }
        $body['unitPrice'] = $this->unitPrice;
        $body['taxRate'] = $this->taxRate;
        $body['taxAmount'] = $this->taxAmount;
        $body['grossTotalAmount'] = $this->grossTotalAmount;
        $body['netTotalAmount'] = $this->netTotalAmount;

        return (!empty($body)) ? $body : null;
    }

    public function getReference(): string
    {
        return $this->reference;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getQuantity(): float
    {
        return $this->quantity;
    }

    public function getUnit(): string
    {
        return $this->unit;
    }

    public function getUnitPrice(): float
    {
        return $this->unitPrice / 100;
    }

    public function getTaxRate(): float
    {
        return $this->taxRate / 100;
    }

    public function getTaxAmount(): float
    {
        return $this->taxAmount / 100;
    }

    public function getGrossTotalAmount(): float
    {
        return $this->grossTotalAmount / 100;
    }

    public function getNetTotalAmount(): float
    {
        return $this->netTotalAmount / 100;
    }

    public function setReference(string $reference): void
    {
        $this->reference = $reference;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function setQuantity(float $quantity): void
    {
        $this->quantity = $quantity;
    }

    public function setUnit(string $unit): void
    {
        $this->unit = $unit;
    }

    public function setUnitPrice($unitPrice): void
    {
        $this->unitPrice = is_float($unitPrice) ? $this->setFloatAmount($unitPrice) : $unitPrice;
    }

    public function setTaxRate($taxRate): void
    {
        $this->taxRate = is_float($taxRate) ? $this->setFloatAmount($taxRate) : $taxRate;
    }

    public function setTaxAmount($taxAmount): void
    {
        $this->taxAmount = is_float($taxAmount) ? $this->setFloatAmount($taxAmount) : $taxAmount;
    }

    public function setGrossTotalAmount($grossTotalAmount): void
    {
        $this->grossTotalAmount = is_float($grossTotalAmount) ? $this->setFloatAmount($grossTotalAmount) : $grossTotalAmount;
    }

    public function setNetTotalAmount($netTotalAmount): void
    {
        $this->netTotalAmount = is_float($netTotalAmount) ? $this->setFloatAmount($netTotalAmount) : $netTotalAmount;
    }
}
