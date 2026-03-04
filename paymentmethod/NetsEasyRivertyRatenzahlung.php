<?php
declare(strict_types=1);
namespace Plugin\s360_netseasy_shop5\paymentmethod;
use Plugin\s360_netseasy_shop5\paymentmethod\Interfaces\PaymentMethodConfigurable;

class NetsEasyRivertyRatenzahlung extends NetsEasy implements PaymentMethodConfigurable
{

    public const INTERNAL_NAME = "Installment";
    public const SUPPORTED_COUNTRIES = ['NO','SE','DE','AT'];
    public const SUPPORTED_CURRENCIES = ['NOK','SEK','EUR'];
    
    public function init($nAgainCheckout = 0)
    {
        parent::init($nAgainCheckout);
        $this->name = 'Nets Easy Riverty Ratenzahlung';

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