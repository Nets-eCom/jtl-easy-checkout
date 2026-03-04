<?php
declare(strict_types=1);
namespace Plugin\s360_netseasy_shop5\paymentmethod;
use Plugin\s360_netseasy_shop5\paymentmethod\Interfaces\PaymentMethodConfigurable;

class NetsEasyTrustly extends NetsEasy implements PaymentMethodConfigurable
{

    public const INTERNAL_NAME = "Trustly";
    public const SUPPORTED_COUNTRIES = ['AT', 'CZ', 'DE', 'DK', 'EE', 'ES', 'FI', 'GB', 'LV', 'LT', 'NL', 'NO', 'PL', 'SE', 'SK'];
    public const SUPPORTED_CURRENCIES = ['DKK', 'EUR', 'GBP', 'NOK', 'PLN', 'SEK'];

    public function init($nAgainCheckout = 0)
    {
        parent::init($nAgainCheckout);
        $this->name = 'Nets Easy Trustly';
        return $this;
    }

    public function getPaymentMethodConfiguration(): array
    {
        return ['name' => self::INTERNAL_NAME, 'enabled' => true];
    }

    public function isSelectable(): bool
    {
        return parent::isSelectable() &&
               parent::isSupportedCurrency(self::SUPPORTED_CURRENCIES) &&
               parent::isSupportedCountry(self::SUPPORTED_COUNTRIES);
    }

}