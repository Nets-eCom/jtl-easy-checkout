<?php
declare(strict_types=1);
namespace Plugin\s360_netseasy_shop5\lib\Controller;

use JTL\Checkout\Bestellung;
use JTL\Helpers\Request;
use JTL\Helpers\Text;
use JTL\Shop;
use Plugin\s360_netseasy_shop5\lib\Utils;
use Plugin\s360_netseasy_shop5\lib\Config;
use Plugin\s360_netseasy_shop5\lib\Database;
use Plugin\s360_netseasy_shop5\lib\Session;
use Plugin\s360_netseasy_shop5\lib\Controller\OrderController;
use JTL\Plugin\Payment\Method;
use Plugin\s360_netseasy_shop5\paymentmethod\NetsEasy;

/**
 * Class HookController
 * Controls all hook calls.
 */
class HookController
{
    use Utils;

    private int $hook;
    private array $args;
    private Config $config;
    private OrderController $orderController;
    private Database $database;
    private Session $session;

    public function __construct(int $hook, array $args)
    {
        $this->hook = $hook;
        $this->args = $args;
        $this->orderController = OrderController::getInstance();
        $this->config = Config::getInstance();
        $this->database = Database::getInstance();
        $this->session = Session::getInstance();
    }

    public function handle(): void
    {
            switch ($this->hook) {
                case \HOOK_SMARTY_OUTPUTFILTER: // 140
                    $this->handleSmartyOutputFilter();
                    break;
                case \HOOK_BESTELLUNGEN_XML_BEARBEITESET: // 159
                    $this->handleBestellungenXmlBearbeitet();
                    break;
                case \HOOK_LASTJOBS_HOLEJOBS: // 134
                    $this->database->deleteOldNotifications();
                    break;
                default:
                    break;
            }
    }

    private function handleSmartyOutputFilter(): void
    {
        if (Shop::getPageType() === PAGE_BESTELLVORGANG &&
            $this->config->getCheckoutType() === Config::CHECKOUT_TYPE_EMBEDDED) {
            $cModulId = $_SESSION["Zahlungsart"]->cModulId ?? null;

            if ($cModulId === null) {
                $cModulId = $this->config->getModulID();
            }

            $paymentMethod = Method::create($cModulId);

            if($paymentMethod instanceof NetsEasy) {
                $this->assignSmartyVariables();
                $this->replaceTemplateInHtml();
            }
        }

        $this->handleNonAjaxRequests();
    }

    private function assignSmartyVariables(): void
    {
        
        Shop::Smarty()->assign('s360_netseasy_translate', $this->config->getTranslations());
        Shop::Smarty()->assign("s360netsEasyCheckoutKey", $this->config->getCheckoutKey());
        Shop::Smarty()->assign("s360mode", $this->config->getMode());
        Shop::Smarty()->assign("s360embeddedEndpoint", $this->database->getLinkEmbeddedUrl()); // embedded url
        Shop::Smarty()->assign("s360netsEasyReturnUrl", $this->database->getLinkReturnUrl());
        Shop::Smarty()->assign("s360netsEasyCancelUrl", $this->database->getLinkCancelUrl());
        Shop::Smarty()->assign("s360netsEasyAbortUrl", $this->database->getAbortUrl());
        Shop::Smarty()->assign('s360netsEasyPaymentId', Text::filterXSS($_REQUEST['paymentId'] ?? ($_REQUEST['paymentid'] ?? '')));
        $language = $this->config->getSupportedLanguage();
        if ($language) {
            Shop::Smarty()->assign("s360checkoutLanguage", $language);
        }
    }

    private function replaceTemplateInHtml(): void
    {
        $tpl_file = $this->config->getPlugin()->getPaths()->getFrontendPath() . 'template/iframe.tpl';
        $template = Shop::Smarty()->fetch($tpl_file);
        $selector = $this->config->getPQSelector();
        $method = $this->config->getPQMethod();
        pq($selector)->$method($template);
        $hide = $this->config->getPQHide();
        pq($hide)->replaceWith("");
    }

    private function handleNonAjaxRequests(): void
    {
        if (!Request::isAjaxRequest() && Shop::get('netseasy_frontend_link') === null && !in_array(Shop::getPageType(), [PAGE_BESTELLVORGANG, PAGE_BESTELLABSCHLUSS, PAGE_404], true)) {
            $sessPaymentId = $this->session->getData("paymentId");
            $orderAmount = $this->session->getData("orderAmount");
            $checkoutCompleted = $this->session->getData("checkoutCompleted");
            if (!empty($sessPaymentId)) {
                if ($checkoutCompleted) {
                    $this->handleCancelPayment($sessPaymentId, $orderAmount);
                } else {
                    $this->handleTerminatePayment($sessPaymentId);
                }
            }
            $this->session->unsetData();
        }
    }

    private function handleCancelPayment(string $paymentId, float $orderAmount): void
    {
        if ($this->config->debugFrontend()) {
            $this->debug("outside checkout -> cancelPayment");
        }
        $this->orderController->cancelPayment($paymentId, $orderAmount);
    }

    private function handleTerminatePayment(string $paymentId): void
    {
        if ($this->config->debugFrontend()) {
            $this->debug("outside checkout -> terminatePayment");
        }
        $this->orderController->terminatePayment($paymentId);
    }

    private function handleBestellungenXmlBearbeitet(): void
    {
        $this->debug("hook: " . \HOOK_BESTELLUNGEN_XML_BEARBEITESET, __FUNCTION__);
        $orderBeforeSync = $this->args['oBestellung'];
        // Reload order from the database, this is the order after the sync.
        $orderAfterSync = new Bestellung($orderBeforeSync->kBestellung);
        $this->debug("orderAfterSync: " . print_r($orderAfterSync, true), __FUNCTION__);
        $this->orderController->hookChargePayment($orderAfterSync);
    }
}
