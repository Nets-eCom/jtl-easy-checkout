<?php
declare(strict_types=1);
namespace Plugin\s360_netseasy_shop5\paymentmethod;
use Plugin\s360_netseasy_shop5\paymentmethod\Interfaces\PaymentMethodConfigurable;

class NetsEasySofort extends NetsEasy implements PaymentMethodConfigurable
{
    public const INTERNAL_NAME = "Sofort";
    public const SUPPORTED_COUNTRIES = ['DE', 'AT', 'IT', 'NL', 'PL', 'ES', 'BE', 'CH', 'GB'];
    public const SUPPORTED_CURRENCIES = ['EUR','GBP','CHF'];

    public function init($nAgainCheckout = 0)
    {
        parent::init($nAgainCheckout);
        $this->name = 'Nets Easy Sofort';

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