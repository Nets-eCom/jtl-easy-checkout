<?php
declare(strict_types=1);
namespace Plugin\s360_netseasy_shop5\paymentmethod;
use Plugin\s360_netseasy_shop5\paymentmethod\Interfaces\PaymentMethodConfigurable;

class NetsEasyKlarna extends NetsEasy implements PaymentMethodConfigurable
{
    public const INTERNAL_NAME = "Klarna";
    public const SUPPORTED_COUNTRIES = ['NO','SE','DK','AT','FI','DE','CH','GB','US','PL'];
    public const SUPPORTED_CURRENCIES = ['SEK','NOK','DKK','EUR','CHF','PLN','GBP','USD'];

    public function init($nAgainCheckout = 0)
    {
        parent::init($nAgainCheckout);
        $this->name = 'Nets Easy Klarna';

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