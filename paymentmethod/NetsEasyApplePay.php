<?php
declare(strict_types=1);
namespace Plugin\s360_netseasy_shop5\paymentmethod;
use Plugin\s360_netseasy_shop5\paymentmethod\Interfaces\PaymentMethodConfigurable;
use Detection\MobileDetect;
class NetsEasyApplePay extends NetsEasy implements PaymentMethodConfigurable
{

    public const INTERNAL_NAME = "ApplePay";
    public const SUPPORTED_COUNTRIES = ['ALL'];
    public const SUPPORTED_CURRENCIES = ['ALL'];

    public function init($nAgainCheckout = 0)
    {
        parent::init($nAgainCheckout);
        $this->name = 'Nets Easy ApplePay';

        return $this;
    }

    public function getPaymentMethodConfiguration(): array
    {
        return ['name' => self::INTERNAL_NAME, 'enabled' => true];
    }

    public function isSelectable(): bool
    {
        $detect = new MobileDetect();
        $isApple = $detect->isiOS() || stripos($_SERVER['HTTP_USER_AGENT'], 'Macintosh') !== false;
        
        return parent::isSelectable() &&
               parent::isSupportedCurrency(self::SUPPORTED_CURRENCIES) &&
               parent::isSupportedCountry(self::SUPPORTED_COUNTRIES) &&
               $isApple;
    }
}