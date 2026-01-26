<?php
declare(strict_types=1);

namespace Plugin\s360_netseasy_shop5\lib\Service;

use JTL\Checkout\Bestellung;
use JTL\Helpers\Order;
use JTL\Session\Frontend;
use JTL\Plugin\Payment\Method;
use JTL\Shop;
use Plugin\s360_netseasy_shop5\paymentmethod\Interfaces\PaymentMethodConfigurable;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Operation\CreatePaymentRequest;
use Plugin\s360_netseasy_shop5\lib\Utils;
use Plugin\s360_netseasy_shop5\lib\Session;
use Plugin\s360_netseasy_shop5\lib\Config;
use Plugin\s360_netseasy_shop5\lib\Database;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\Webhook;
use Plugin\s360_netseasy_shop5\lib\Controller\WebhookController;
use Plugin\s360_netseasy_shop5\lib\Controller\OrderController;

use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\OrderItem;
use JTL\Cart\CartItem;
use JTL\Helpers\Tax;
use Plugin\s360_netseasy_shop5\lib\Converter;

class PaymentService
{
    use Utils;
    protected $orderController;
    private $config;
    private $database;
    private $session;

    public function __construct(OrderController $orderController)
    {
        $this->config = Config::getInstance();
        $this->database = Database::getInstance();
        $this->session = Session::getInstance();
        $this->orderController = $orderController;
    }

    /**
    * Creates a payment by initializing and configuring the CreatePaymentRequest.
    * It sets up the payment method and applies necessary configurations based on the payment method.
    *
    * @param Bestellung $jtlOrder The order for which the payment is to be created.
    * @return CreatePaymentRequest|bool Returns an instance of CreatePaymentRequest configured for the payment, or a boolean value indicating the outcome of the operation.
    *
    *
    * @access public
    */
    public function createPayment(Bestellung $jtlOrder)
    {

        $createPaymentRequest = new CreatePaymentRequest();

        $paymentMethod = Method::create($jtlOrder->Zahlungsart->cModulId);

        if($paymentMethod instanceof PaymentMethodConfigurable) {
            $createPaymentRequest->setPaymentMethodsConfiguration(
                $paymentMethod->getPaymentMethodConfiguration()
            );
        }

        /*
         * Set currency from jtlOrder
         */
        $createPaymentRequest->getOrder()->setCurrency($jtlOrder->Waehrung->getCode());

        /*
         * Set reference - this reference WILL be updated later, but it is at the moment technically needed for invoice/installments to work!
         * At this point, the cBestellNr is a generated value, see fakeBestellung() in the core.
         */
        $createPaymentRequest->getOrder()->setReference($jtlOrder->cBestellNr);

        /*
         * Set total amount by JTL calculation
         */
        $total = $_SESSION["Warenkorb"]->gibGesamtsummeWaren(true, true);

        $orderAmount = 0;
        $orderTaxAmount = 0;

        /*
         * Set item amounts by JTL calculation
         */
        $cumulatedDelta = 0;
        $cumulatedDeltaNet = 0;

        foreach ($jtlOrder->Positionen as $pos) {
            $item = $this->orderController->createNetsEasyOrderItem($pos, $cumulatedDelta, $cumulatedDeltaNet);
            $createPaymentRequest->getOrder()->addItem($item);
        }

        $orderAmount = (int) round((array_sum(array_map(static fn(OrderItem $item) => $item->getGrossTotalAmount(), $createPaymentRequest->getOrder()->getItems())) * 100));
        $difference = (int) (round($_SESSION["Warenkorb"]->gibGesamtsummeWaren(true,true), 2) * 100 - $orderAmount);

        if ($difference !== 0) {
            // do this only when currency = EUR (for example by DKK strange rounding behaviour)
            if($jtlOrder->Waehrung->getCode() === "EUR"){
                $createPaymentRequest->getOrder()->addItem($this->mapRoundingDifference($difference, $orderAmount));
            }
        }

        $createPaymentRequest->getOrder()->setAmount($orderAmount / 100);

        if ($this->session->isUsingAccountBalance()) {
            $balance = Order::getOrderCredit() * Frontend::getCurrency()->getConversionFactor() * -1;
            $item = $this->orderController->createAccountBalanceItem($balance);
            $createPaymentRequest->getOrder()->addItem($item);

        }

        /*
         * The integrationType will be set to HostedPaymentPage or EmbeddedCheckout.
         */
        $checkoutType = $this->config->getCheckoutType();
        $createPaymentRequest->getCheckout()->setIntegrationType($checkoutType);

        /*
         * The returnUrl will be set to the plugins own controller URL that
         * will handle successful returns.
         */
        if ($checkoutType === Config::CHECKOUT_TYPE_HOSTED) {
            $returnUrl = $this->database->getLinkReturnUrl();
            $createPaymentRequest->getCheckout()->setReturnUrl($returnUrl);
        }
        /*
         * The consumer object will be filled from the current customer in
         * the shop session.
         */
        $email = $jtlOrder->oRechnungsadresse->cMail;
        $createPaymentRequest->getCheckout()->getConsumer()->setEmail($email);

        /*
         * Set shipping address data
         */
        if (!empty($jtlOrder->Lieferadresse)) {
            $addressLine1 = $jtlOrder->Lieferadresse->cStrasse . " " . $jtlOrder->Lieferadresse->cHausnummer;
            $createPaymentRequest->getCheckout()->getConsumer()->getShippingAddress()->setAddressLine1($addressLine1);
            $addressLine2 = $jtlOrder->oRechnungsadresse->cAdressZusatz;
            if (!empty($addressLine2)) {
                $createPaymentRequest->getCheckout()->getConsumer()->getShippingAddress()->setAddressLine2($addressLine2);
            }
            $postalCode = $jtlOrder->Lieferadresse->cPLZ;
            $createPaymentRequest->getCheckout()->getConsumer()->getShippingAddress()->setPostalCode($postalCode);
            $city = $jtlOrder->Lieferadresse->cOrt;
            $createPaymentRequest->getCheckout()->getConsumer()->getShippingAddress()->setCity($city);
            $cland = $jtlOrder->Lieferadresse->cLand;
            $country = \Plugin\s360_netseasy_shop5\lib\Converter::getIso3($cland);
            $createPaymentRequest->getCheckout()->getConsumer()->getShippingAddress()->setCountry($country);
        }

        /*
         * Set phone number
         */
        $phoneNumber = $jtlOrder->oRechnungsadresse->cMobil;
        if (empty($phoneNumber)) {
            $phoneNumber = $jtlOrder->oRechnungsadresse->cTel;
        }
        if (!empty($phoneNumber)) {
            [$prefix, $number] = Converter::splitPhoneNumber($phoneNumber);
            if (empty($prefix)) {
                // If the prefix is empty, we try to "guess" it by country - but in that case we might have to remove a leading zero from the phone number itself.
                $prefix = Converter::getPhonePrefix($jtlOrder->oRechnungsadresse->cLand);
            }
            if (!empty($prefix) && !empty($number)) {
                $createPaymentRequest->getCheckout()->getConsumer()->getPhoneNumber()->setPrefix($prefix);
                $createPaymentRequest->getCheckout()->getConsumer()->getPhoneNumber()->setNumber($number);
            }
        }

        /*
         * Set private person or company
         */
        $firstName = $jtlOrder->oRechnungsadresse->cVorname;
        $lastName = $jtlOrder->oRechnungsadresse->cNachname;
        if (!empty($jtlOrder->oRechnungsadresse->cUSTID)) {
            $companyName = $jtlOrder->oRechnungsadresse->cFirma;
            if (!empty($companyName)) {
                $createPaymentRequest->getCheckout()->getConsumer()->getCompany()->setName($companyName);
            }
            $createPaymentRequest->getCheckout()->getConsumer()->getCompany()->getContact()->setFirstName($firstName);
            $createPaymentRequest->getCheckout()->getConsumer()->getCompany()->getContact()->setLastName($lastName);
        } else {
            $createPaymentRequest->getCheckout()->getConsumer()->getPrivatePerson()->setFirstName($firstName);
            $createPaymentRequest->getCheckout()->getConsumer()->getPrivatePerson()->setLastName($lastName);
        }

        /*
         * The termsUrl will be determined from the respective link type in the
         * shop or will be taken from the override option if it was provided.
         */
        $termsUrl = $this->config->getTermsUrl();
        if (empty($termsUrl)) {
            $termsUrl = $this->database->getTermsUrl();
        }
        $createPaymentRequest->getCheckout()->setTermsUrl($termsUrl);

        /*
         * The merchantTermsUrl will be set from the respective option if
         * it was provided.
         */
        $merchantTermsUrl = $this->config->getMerchantTermsUrl();
        if (!empty($merchantTermsUrl)) {
            $createPaymentRequest->getCheckout()->setMerchantTermsUrl($merchantTermsUrl);
        }

        /*
         * The option charge will always be set to false, even on immediate
         * capture to allow for the plugin to perform validations before
         * creating the actual order without running the risk of having to
         * immediately refund a charged amount.
         */
        $createPaymentRequest->getCheckout()->setCharge(false);

        /*
         * The merchantHandlesConsumerData flag will be set to true.
         */
        $createPaymentRequest->getCheckout()->setMerchantHandlesConsumerData(true);

        /*
         * The locale to be used should be determined by the currently active
         * language in the JTL-Shop. All other languages not listed above should
         * be mapped to en-GB as a fallback.
         */
        $locale = $this->config->getFrontendLocale();
        $createPaymentRequest->getCheckout()->setCountryCode($locale);

        /*
         * Webhook Handling
         */
        $webhookUrl = $this->database->getLinkWebhookUrl();
        $apiHash256 = WebhookController::getApiHash($this->config->getApiKey());

        $data = ["url" => $webhookUrl, "authorization" => $apiHash256];

        $eventNames = [
            Config::WEBHOOK_PAYMENT_CREATED,
            Config::WEBHOOK_PAYMENT_RESERVATION_CREATED2,
            Config::WEBHOOK_PAYMENT_CHECKOUT_COMPLETED,
            Config::WEBHOOK_PAYMENT_CHARGE_CREATED2,
            Config::WEBHOOK_PAYMENT_CHARGE_FAILED,
            Config::WEBHOOK_PAYMENT_REFUND_INITIATED2,
            Config::WEBHOOK_PAYMENT_REFUND_FAILED,
            Config::WEBHOOK_PAYMENT_REFUND_COMPLETED,
            Config::WEBHOOK_PAYMENT_CANCEL_CREATED,
            Config::WEBHOOK_PAYMENT_CANCEL_FAILED,
        ];

        $createPaymentRequestNotification = $createPaymentRequest->getNotification();

        foreach ($eventNames as $eventName) {
            $webhook = new Webhook($data);
            $webhook->setEventName($eventName);
            $createPaymentRequestNotification->addWebhook($webhook);
        }


        if ($checkoutType === Config::CHECKOUT_TYPE_EMBEDDED) {
            $checkoutUrl = Shop::Container()->getLinkService()->getStaticRoute('bestellvorgang.php');
            $createPaymentRequest->getCheckout()->setUrl($checkoutUrl);
            $createPaymentRequest->getCheckout()->getAppearance()->getTextOptions()->setCompletePaymentButtonText("order");
            $createPaymentRequest->getCheckout()->getAppearance()->getDisplayOptions()->setShowMerchantName(true);
            $createPaymentRequest->getCheckout()->getAppearance()->getDisplayOptions()->setShowOrderSummary(false);
        }
        if ($checkoutType === Config::CHECKOUT_TYPE_HOSTED) {
            /*
             * The cancelUrl will be set to the plugins own controller URL that will handle cancelled payments.
             */
            $cancelUrl = $this->database->getLinkCancelUrl();
            $createPaymentRequest->getCheckout()->setCancelUrl($cancelUrl);
        }
        if ($checkoutType !== Config::CHECKOUT_TYPE_EMBEDDED && $checkoutType !== Config::CHECKOUT_TYPE_HOSTED) {
            $this->debug("checkoutType is not set, aborting request", __FUNCTION__);
            return false;
        }

        return $createPaymentRequest;

    }

    /**
     * Helper for CartItem::getTaxRate() as this does not exist prior to JTL 5.1.0.
     *
     * @param CartItem|\stdClass $cartItem
     * @return float
     */
    private function getTaxRate($cartItem): float
    {
        if (version_compare(APPLICATION_VERSION, '5.1.0', '>=')) {
            // Try to get accurate taxrate
            return CartItem::getTaxRate($cartItem);
        }

        // JTL 5.0.x
        $taxRate = Tax::getSalesTax(0);
        if (($cartItem->kSteuerklasse ?? 0) === 0) {
            if (isset($cartItem->fMwSt)) {
                $taxRate = $cartItem->fMwSt;
            } elseif (isset($cartItem->Artikel)) {
                $taxRate = ($cartItem->Artikel->kSteuerklasse ?? 0) > 0
                    ? Tax::getSalesTax((int) $cartItem->Artikel->kSteuerklasse)
                    : $cartItem->Artikel->fMwSt;
            }
        } else {
            $taxRate = Tax::getSalesTax((int) $cartItem->kSteuerklasse);
        }

        return (float) $taxRate;
    }

    /**
     * Map the rounding difference.
     *
     * @param integer $difference
     * @param integer $orderAmount
     * @return OrderItem
    */
    private function mapRoundingDifference(int $difference, &$orderAmount) : OrderItem
    {
        $orderAmount += $difference;

        return new OrderItem([
            'reference'         => "roundDiff",
            'name'         => "roundDiff",
            'quantity'     => 1,
            'unit'         => 'pcs',
            'unitPrice'   => $difference,
            'grossTotalAmount' => $difference,
            'netTotalAmount' => $difference,

        ]);
    }


}