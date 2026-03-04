<?php
declare(strict_types=1);
namespace Plugin\s360_netseasy_shop5\lib;

use JTL\Plugin\PluginInterface;
use JTL\Shop;
use JTL\Plugin\Helper as PluginHelper;
use JTL\Plugin\Plugin;
use JTL\Plugin\Data\PaymentMethod;
use Plugin\s360_netseasy_shop5\lib\Utils;
use Plugin\s360_netseasy_shop5\lib\Converter;
use JTL\Mail\Mail\Mail;
use JTL\Shopsetting;

class Config
{

    use Utils;

    public const PLUGIN_ID = "s360_netseasy_shop5";
    private const SUPPORTED_CURRENCIES = ['DKK', 'EUR', 'GBP', 'NOK', 'SEK', 'USD',
        'PLN', 'CHF'];
    private const SUPPORTED_LANGUAGES = [
        'GB' => 'en-GB', 'DK' => 'da-DK', 'NL' => 'nl-NL', 'FI' => 'fi-FI',
        'FR' => 'fr-FR', 'DE' => 'de-DE', 'NO' => 'nb-NO', 'PL' => 'pl-PL',
        'ES' => 'es-ES', 'SK' => 'sk-SK', 'SE' => 'sv-SE', 'eng' => 'en-GB',
        'ger' => 'de-DE'];

    /** PAYMENT CHARGE STATUS */
    public const PAYMENT_CHARGE_MANUAL = 0;
    public const PAYMENT_CHARGE_IMMEDIATE = 1;
    public const PAYMENT_CHARGE_FIRST_SHIPMENT = 2;
    public const PAYMENT_CHARGE_COMPLETE_SHIPMENT = 3;

    /** PAYMENT REFUND STATUS */
    public const PAYMENT_REFUND_STATUS_PENDING = "Pending";
    private const PAYMENT_REFUND_STATUS_CANCELLED = "Cancelled";
    private const PAYMENT_REFUND_STATUS_FAILED = "Failed";
    public const PAYMENT_REFUND_STATUS_COMPLETED = "Completed";
    private const PAYMENT_REFUND_STATUS_EXPIRED = "Expired";

    /** PAYMENT STATUS TYPE */
    private const PAYMENT_STATUS_VOID = "void";
    public const PAYMENT_STATUS_PENDING = "pending";
    public const PAYMENT_STATUS_RESERVED = "reserved";
    public const PAYMENT_STATUS_CANCELLED = "cancelled";
    public const PAYMENT_STATUS_CANCEL_FAILED = "cancel failed";
    public const PAYMENT_STATUS_CHARGED = "charged";
    public const PAYMENT_STATUS_CHARGED_PARTIAL = "partial charged";
    public const PAYMENT_STATUS_CHARGE_FAILED = "charge failed";
    public const PAYMENT_STATUS_REFUND_INITIATED = "refund initiated";
    public const PAYMENT_STATUS_REFUNDED = "refunded";
    public const PAYMENT_STATUS_REFUNDED_PARTIAL = "partial refunded";
    public const PAYMENT_STATUS_REFUND_FAILED = "refund failed";

    /** WEBHOOKS */
    public const WEBHOOK_PAYMENT_CREATED = "payment.created";
    public const WEBHOOK_PAYMENT_RESERVATION_CREATED2 = "payment.reservation.created.v2";
    public const WEBHOOK_PAYMENT_CHECKOUT_COMPLETED = "payment.checkout.completed";
    public const WEBHOOK_PAYMENT_CHARGE_CREATED2 = "payment.charge.created.v2";
    public const WEBHOOK_PAYMENT_CHARGE_FAILED = "payment.charge.failed";
    public const WEBHOOK_PAYMENT_REFUND_INITIATED2 = "payment.refund.initiated.v2";
    public const WEBHOOK_PAYMENT_REFUND_FAILED = "payment.refund.failed";
    public const WEBHOOK_PAYMENT_REFUND_COMPLETED = "payment.refund.completed";
    public const WEBHOOK_PAYMENT_CANCEL_CREATED = "payment.cancel.created";
    public const WEBHOOK_PAYMENT_CANCEL_FAILED = "payment.cancel.failed";

    /** DATABASE TABLES */
    public const TABLE_NAME_ORDER = "xplugin_s360_netseasy_shop5_orders";
    public const TABLE_NAME_NOTIFICATION = "xplugin_s360_netseasy_shop5_notifications";
    public const TABLE_NAME_CHARGES = "xplugin_s360_netseasy_shop5_charges";

    /** CHECKOUT TYPES */
    public const CHECKOUT_TYPE_HOSTED = "HostedPaymentPage";
    public const CHECKOUT_TYPE_EMBEDDED = "EmbeddedCheckout";

    private static $instance;

    public static function getInstance(): Config
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private PluginInterface $plugin;

    /**
     * @var Database
     */
    private Database $database;
    private $paymethod;
    private $pluginversion;
    private $apikey;
    private $checkoutkey;
    private $moduleID;
    private $translations;
    private $frontendLocale;
    // set by config options via info.xml
    private $active;
    private $mode;
    private $checkout;
    private $apikeylive;
    private $checkoutkeylive;
    private $apikeytest;
    private $checkoutkeytest;
    private $generaltermsurl;
    private $merchanttermsurl;
    private $chargetype;
    private $infomail;
    private $maillanguage;
    private $debugfrontend;
    private $debugbackend;
    private $pqselector;
    private $pqmethod;
    private $pqhide;

    protected function __construct()
    {
        $this->plugin = PluginHelper::getPluginById(self::PLUGIN_ID);
        $this->pluginversion = $this->plugin->getCurrentVersion();
        $this->database = Database::getInstance();
        $this->paymethod = $this->plugin->getPaymentMethods()->getMethods()[0]; //only one method defined
        $this->moduleID = $this->paymethod->getModuleID();

        $this->setConfigOptions();
        $this->determineKeysByMode();
        $this->infomail = $this->determineInfoMail();
        $this->registerTranslations();

        $this->frontendLocale = $this->determineLocale();
    }

    private function determineKeysByMode(): void
    {
        if ($this->mode === "sandbox") {
            $this->apikey = $this->getApiKeyTest();
            $this->checkoutkey = $this->getCheckoutKeyTest();
        } else {
            $this->apikey = $this->getApiKeyLive();
            $this->checkoutkey = $this->getCheckoutKeyLive();
        }
    }

    private function determineInfoMail()
    {
        return !empty($this->infomail) ? filter_var($this->infomail, FILTER_SANITIZE_EMAIL) : Shop::getSettingValue(CONF_EMAILS, 'email_master_absender');
    }

    private function determineLocale()
    {
        $lang = isset($_SESSION['currentLanguage']) ? $_SESSION['currentLanguage']->getIso639() : null;
        return Converter::getIso3($lang);
    }

    public function translate($key): string
    {
        return $this->translations[$key] ?? "Translation text for '$key' not found.";
    }

    private function registerTranslations(): void
    {
        $translations = $this->plugin->getLocalization()->getTranslations();
        $this->translations = $translations;
    }

    public function getTranslations(): array
    {
        return $this->translations;
    }


    private function setConfigOptions(): void
    {
        $this->active = $this->plugin->getConfig()->getValue("active");
        $this->mode = $this->plugin->getConfig()->getValue('mode');
        $this->checkout = $this->plugin->getConfig()->getValue('checkout');
        $this->apikeylive = $this->plugin->getConfig()->getValue('apikeylive');
        $this->checkoutkeylive = $this->plugin->getConfig()->getValue('checkoutkeylive');
        $this->apikeytest = $this->plugin->getConfig()->getValue('apikeytest');
        $this->checkoutkeytest = $this->plugin->getConfig()->getValue('checkoutkeytest');
        $this->generaltermsurl = $this->plugin->getConfig()->getValue('generaltermsurl');
        $this->merchanttermsurl = $this->plugin->getConfig()->getValue('merchanttermsurl');
        $this->chargetype = $this->plugin->getConfig()->getValue('chargetype');
        $this->infomail = $this->plugin->getConfig()->getValue('infomail');
        if (empty($this->infomail)) {
            $this->infomail = Shopsetting::getInstance()->getValue(CONF_EMAILS, "email_master_absender");
        }
        $this->maillanguage = $this->plugin->getConfig()->getValue('maillanguage');
        $this->debugfrontend = $this->plugin->getConfig()->getValue('debugfrontend');
        $this->debugbackend = $this->plugin->getConfig()->getValue('debugbackend');
        $this->pqselector = $this->plugin->getConfig()->getValue('pqselector');
        $this->pqmethod = $this->plugin->getConfig()->getValue('pqmethod');
        $this->pqhide = $this->plugin->getConfig()->getValue('pqhide');
    }

    public function sendMail($type, $templateData = []): void
    {

        $data = new \stdClass();
        $data->tkunde = new \stdClass();
        $data->tkunde->cMail = $this->infomail;
        $data->tkunde->cVorname = "Admin";
        $data->tkunde->cNachname = Shop::getSettingValue(CONF_GLOBAL, 'global_shopname');
        $data->tkunde->kSprache = !empty($this->maillanguage) ? $this->maillanguage : 1;
        $data->templateData = (object) $templateData;

        $mailer = Shop::Container()->get(\JTL\Mail\Mailer::class);
        /** @var \JTL\Mail\Mailer $mailer */
        $mail = (new Mail())->createFromTemplateID('kPlugin_' . $this->plugin->getID() . '_' . $type, $data);
        $mailer->send($mail);
    }

    public function isSupportedCurrency($currencyCode): bool
    {
        $supported = in_array($currencyCode, self::SUPPORTED_CURRENCIES, true);
        if (!$supported) {
            $this->debug("Selected currency is not supported. " . "(" . $currencyCode . ")", __FUNCTION__);
        }
        return $supported;
    }

    public function getApiConfig(): object
    {
        return (object) ["mode" => $this->getMode(), "apiKey" => $this->getApiKey()];
    }

    public function getPlugin(): PluginInterface
    {
        return $this->plugin;
    }

    public function getModulID(): string
    {
        return $this->moduleID;
    }

    public function getFrontendLocale(): ?string
    {
        return $this->frontendLocale;
    }

    public function isActive(): bool
    {
        if (!$this->active) {
            $this->debug("Nets Easy Plugin is not active.", __FUNCTION__);
        }
        return (bool) $this->active;
    }

    public function getMode(): string
    {
        return $this->mode;
    }

    public function getCheckoutType(): string
    {
        return $this->checkout;
    }

    public function getApiKey(): string
    {
        return $this->apikey;
    }

    public function getCheckoutKey(): string
    {
        return $this->checkoutkey;
    }

    public function getTermsUrl(): string
    {
        return $this->generaltermsurl;
    }

    public function getMerchantTermsUrl(): string
    {
        return $this->merchanttermsurl;
    }

    public function getChargeType(): int
    {
        return (int) $this->chargetype;
    }

    public function getInfoMail(): string
    {
        return $this->infomail;
    }

    public function debugFrontend(): bool
    {
        return (bool) $this->debugfrontend;
    }

    public function debugBackend(): bool
    {
        return (bool) $this->debugbackend;
    }

    public function getPaymethod(): PaymentMethod
    {
        return $this->paymethod;
    }

    public function getPQSelector(): string
    {
        return !empty($this->pqselector) ? $this->pqselector : "#panel-submit-order .checkout-button-row";
    }

    public function getPQMethod(): string
    {
        return $this->pqmethod;
    }

    public function getPQHide(): string
    {
        return !empty($this->pqhide) ? $this->pqhide : "#complete-order-button";
    }

    private function getApiKeyTest(): string
    {
        if ($this->checkout === self::CHECKOUT_TYPE_HOSTED && empty($this->apikeytest)) {
            $this->active = 0;
        }
        return $this->apikeytest;
    }

    private function getApiKeyLive(): string
    {
        if ($this->checkout === self::CHECKOUT_TYPE_HOSTED && empty($this->apikeylive)) {
            $this->active = 0;
        }
        return $this->apikeylive;
    }

    private function getCheckoutKeyTest(): string
    {
        if ($this->checkout === self::CHECKOUT_TYPE_EMBEDDED && empty($this->checkoutkeytest)) {
            $this->active = 0;
        }
        return $this->checkoutkeytest;
    }

    private function getCheckoutKeyLive(): string
    {
        if ($this->checkout === self::CHECKOUT_TYPE_EMBEDDED && empty($this->checkoutkeylive)) {
            $this->active = 0;
        }
        return $this->checkoutkeylive;
    }

    public function getSupportedLanguage()
    {
        //use language
        $lang = Shop::getLanguage(true);
        if (isset(self::SUPPORTED_LANGUAGES[$lang])) {
            return self::SUPPORTED_LANGUAGES[$lang];
        }

        //use country
        $country = \JTL\Session\Frontend::getCustomer()->cLand;
        if (isset(self::SUPPORTED_LANGUAGES[$country])) {
            return self::SUPPORTED_LANGUAGES[$country];
        }

        return false;
    }

    /**
     * Checks shop version
     * @return int|bool
     */
    public function isShopAtLeast52()
    {
        return version_compare(\APPLICATION_VERSION, '5.2.0-beta', '>=');
    }

    public function getPluginVersion()
    {
        return $this->pluginversion;
    }
}
