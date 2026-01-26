<?php
declare(strict_types=1);

namespace Plugin\s360_netseasy_shop5\lib\Controller;

use Exception;
use JTL\Cart\PersistentCart;
use JTL\Shop;
use Plugin\s360_netseasy_shop5\lib\Database;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\Charge;
use Plugin\s360_netseasy_shop5\lib\Session;
use Plugin\s360_netseasy_shop5\lib\Config;
use Plugin\s360_netseasy_shop5\lib\Utils;
use Plugin\s360_netseasy_shop5\lib\Controller\OrderController;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Operation\RetrievePaymentResponse;
use JTL\Alert\Alert;
use JTL\Cart\Cart;
use JTL\Helpers\Text;
use JTL\Helpers\Request;
use JTL\Session\Frontend;
use JTL\Checkout\Bestellung;

/**
 * Description of FrontendController
 *
 */
class FrontendController
{

    use Utils;

    /**
     *
     * @var Config
     */
    private Config $config;

    /**
     *
     * @var Session
     */
    private Session $session;

    /**
     *
     * @var Database
     */
    private Database $database;

    /**
     *
     * @var OrderController
     */
    private OrderController $orderController;

    public function __construct()
    {
        $this->config = Config::getInstance();
        $this->session = Session::getInstance();
        $this->database = Database::getInstance();
        $this->orderController = OrderController::getInstance();
    }

    /**
     * This method is called via AJAX to check - while actively waiting - if a webhook for payment checkout completed has arrived yet.
     * This is only used if the initial return to the return page has not already yielded a completed payment.
     *
     * @return void
     */
    public function notification(): void 
    {
        $paymentId = Text::filterXSS($_POST['paymentId']);

        //schaue in notifications tabelle, ob webhook für paymentId da ist
        $return = [
            "paymentId" => $paymentId,
            "result" => "error",
            "notification" => "not found"
        ];

        $notification = $this->database->selectNotification($paymentId, Config::WEBHOOK_PAYMENT_CHECKOUT_COMPLETED);
        if (!empty($notification)) {
            $return["result"] = "success";
            $return["notification"] = $notification;
        }

        if ($this->config->debugFrontend()) {
            $this->debug("ReturnArray " . print_r($return, true), __FUNCTION__);
        }

        header('Content-Type: application/json');
        echo json_encode($return);
        exit();
    }

    /**
     * This is the cancel endpoint. It is called when the user cancels the checkout or if
     * the active waiting arrives at a timeout.
     *
     * @return void
     */
    public function cancel(): void 
    {
        $paymentId = $this->session->getData("paymentId");
        $cancelType = Text::filterXSS(Request::getVar('ct', 0));
        $businessErrors = json_decode(Request::getVar('errors', "{}"));

        if (!$cancelType) {
            //customer clicks back to shop
            if (!$businessErrors) {
                Shop::Container()->getAlertService()->addAlert(Alert::TYPE_ERROR, $this->config->translate('frontend_payment_terminated'), "frontend_payment_terminated", ['saveInSession' => true]);
            } else {
                foreach ($businessErrors as $key => $errors) {
                    foreach ($errors as $_key => $error) {
                        $error = str_replace("'", "", $error);
                        Shop::Container()->getAlertService()->addAlert(Alert::TYPE_ERROR, $error, $key . "." . $_key . "-" . str_replace(' ', '.', $error), ['saveInSession' => true]);
                    }
                }
            }
            if (!empty($paymentId)) {
                $this->orderController->terminatePayment($paymentId);
            }
        } else {
            //customer returns from hosted checkout but payment could not be confirmed
            Shop::Container()->getAlertService()->addAlert(Alert::TYPE_ERROR, $this->config->translate('frontend_payment_not_confirmed_and_canceled'), "frontend_payment_not_confirmed_and_canceled", ['saveInSession' => true]);
            $amount = $this->session->getData("orderAmount");
            $checkoutCompleted = $this->session->getData("checkoutCompleted");
            if (!empty($paymentId)) {
                if($checkoutCompleted) {
                    $this->orderController->cancelPayment($paymentId, $amount);
                } else {
                    $this->orderController->terminatePayment($paymentId);
                }
            }
            $this->database->deleteOrder($paymentId);
        }
        $this->session->unsetData();
        header('Location: ' . $this->database->getAbortUrl());
        exit();
    }

    /**
     * This is the return method that the user arrives at (usually) after successfully completing the payment on the side of
     * NetsEasy.
     *
     * @return void
     */
    public function return(): void 
    {
        /** Check cart item count */
        if ($this->config->debugFrontend()) {
            $this->debug("Checking cart count", __FUNCTION__);
        }
        $cart = Frontend::getCart();
        if (count($cart->PositionenArr) === 0) {
            if ($this->config->debugFrontend()) {
                $this->debug("Cart has no positions, redirecting to home page.", __FUNCTION__);
            }
            /** This is usually only relevant to avoid bots or manual calls to this site. */
            header('Location: ' . Shop::getURL(true));
            exit();
        }
        if ($this->config->debugFrontend()) {
            $this->debug("Cart has positions. Continuing.", __FUNCTION__);
        }

        /** Check paymentId */
        $this->debug("Checking returned paymentid / paymentId.", __FUNCTION__);
        $returnedPaymentId = Text::filterXSS(Request::getVar('paymentid', ''));
        if (empty($returnedPaymentId)) {
            $returnedPaymentId = Text::filterXSS(Request::getVar('paymentId', ''));
        }

        if (empty($returnedPaymentId)) {
            $this->debug("Empty or no paymentid / paymentId returned, redirecting to home page.", __FUNCTION__);
            header('Location: ' . Shop::getURL(true));
            exit();
        }
        if ($this->config->debugFrontend()) {
            $this->debug("Payment ID given on return is '$returnedPaymentId'. Continuing.", __FUNCTION__);
        }

        $this->debug("Comparing session and returned payment ID '$returnedPaymentId'.", __FUNCTION__);
        $paymentId = $this->session->getData("paymentId");
        if ($returnedPaymentId !== $paymentId) {
            if ($this->config->debugFrontend()) {
                $this->debug("Wrong paymentId returned. Got '$returnedPaymentId' but expected '$paymentId' (from session). Redirecting to home page.", __FUNCTION__);
            }
            $this->session->unsetData();
            header('Location: ' . Shop::getURL(true));
            exit();
        }
        if ($this->config->debugFrontend()) {
            $this->debug("Payment ID in return matches expected payment ID '$paymentId' in session. Continuing.", __FUNCTION__);
        }

        /*
         * Check if the order was really paid with Nets Easy by performing a
         * Retrieve Payment call and inspecting the returned data. The
         * reservedAmount or chargedAmount should match the expected total amount of the order.
         */
        /** @var RetrievePaymentResponse $retrievePaymentResponse */
        $this->debug("Requesting retrievePayment for payment ID '$paymentId'", __FUNCTION__);
        $retrievePaymentResponse = $this->orderController->retrievePayment($paymentId);
        if ($this->config->debugFrontend()) {
            $this->debug("Retrieved Payment Data for payment ID '$paymentId': " . print_r($retrievePaymentResponse, true), __FUNCTION__);
        }

        if($retrievePaymentResponse === null) {
            $this->debug("Retrieved payment response for payment ID '$paymentId' is null. Aborting checkout.", __FUNCTION__);
            Shop::Container()->getAlertService()->addAlert(
                Alert::TYPE_WARNING,
                $this->config->translate('frontend_apiclient_error'),
                "frontend_apiclient_error",
                ['saveInSession' => true]);
            $this->session->unsetData();
            header('Location: ' . $this->database->getAbortUrl());
            exit();
        }

        /*
         * Check if payment is terminated (Terminated means that the payment was technically cancelled before the user went through the payment process completely.)
         */
        $this->debug("Checking if payment for payment ID '$paymentId' is terminated", __FUNCTION__);
        if (!empty($retrievePaymentResponse->getPayment()->getTerminated())) {
            $this->debug("Payment ID '$paymentId' is terminated. Aborting.", __FUNCTION__);
            Shop::Container()->getAlertService()->addAlert(
                Alert::TYPE_WARNING,
                $this->config->translate('frontend_payment_already_terminated'),
                "frontend_payment_already_terminated",
                ['saveInSession' => true]);
            $this->session->unsetData();
            header('Location: ' . $this->database->getAbortUrl());
            exit();
        }
        if ($this->config->debugFrontend()) {
            $this->debug("Payment ID '$paymentId' is not terminated. Continuing.", __FUNCTION__);
        }

        /**
         * nets_scope.pdf page 7 PAYMENT STATUS Summary
         */
        $summary = $retrievePaymentResponse->getPayment()->getSummary();
        $this->debug("Payment summary for payment ID '$paymentId': " . print_r($summary, true), __FUNCTION__);
        
        /**
         * Check if payment has a summary - note that not having this object or only having empty values in it may mean that the payment is not actually completed.
         * The user should then actively wait on this page until they get redirect "here" (or to cancel) again.
         */
        $this->debug("Checking if payment for '$paymentId' is in a final state.", __FUNCTION__);
        if (!$summary->isFilled()) {
            // There are no amounts set on the summary - this also is true if the summary is not present (yet).
            $this->debug("Payment for '$paymentId' is not in a final state, keep the user waiting while we wait for a checkout completed notification.", __FUNCTION__);
            /*
             * If the information cannot be confirmed immediately, the user is held
             * on the return page with a waiting indicator. While the user is
             * waiting, the plugin regularly checks via AJAX calls against the shop
             * backend if the payment was confirmed by an incoming webhook event
             * (payment.checkout.completed).
             *
             * The maximum waiting time is 60 seconds, after which the payment
             * is considered failed if it could not be confirmed.
             */
            Shop::Smarty()->assign("ajaxNotificationEndpoint", $this->database->getLinkNotificationUrl());
            Shop::Smarty()->assign("paymentId", $paymentId);
            Shop::Smarty()->assign("cancelUrl", $this->database->getLinkCancelUrl() . "?ct=1");
            Shop::Smarty()->assign("returnUrl", $this->database->getLinkReturnUrl() . "?paymentid=" . $paymentId . "&rt=1");
            Shop::Smarty()->assign('s360_waitingforpayment', $this->config->translate("frontend_waitingforpayment"));
            return;
        }
        if ($this->config->debugFrontend()) {
            $this->debug("Payment for '$paymentId' is in a final state. Continuing.", __FUNCTION__);
        }

        // DEBUG / TESTING to force display of the webhook waiting site
        if (isset($_COOKIE['netseasyDebugForceWaiting'])) {
            $this->debug("Sending customer to waiting site as requested by DEBUG COOKIE", __FUNCTION__);
            setcookie('netseasyDebugForceWaiting', '', -1, '/');
            Shop::Smarty()->assign("ajaxNotificationEndpoint", $this->database->getLinkNotificationUrl());
            Shop::Smarty()->assign("paymentId", $paymentId);
            Shop::Smarty()->assign("cancelUrl", $this->database->getLinkCancelUrl() . "?ct=1");
            Shop::Smarty()->assign("returnUrl", $this->database->getLinkReturnUrl() . "?paymentid=" . $paymentId . "&rt=1");
            Shop::Smarty()->assign('s360_waitingforpayment', $this->config->translate("frontend_waitingforpayment"));
            return;
        }

        /*
         * Check if payment is canceled
         */
        $this->debug("Checking if payment for payment ID '$paymentId' has been canceled.", __FUNCTION__);
        $canceledAmount = $summary->getCancelledAmount();
        if (!empty($canceledAmount > 0.0)) {
            $this->debug("Payment for '$paymentId' is canceled. Aborting.", __FUNCTION__);
            Shop::Container()->getAlertService()->addAlert(
                Alert::TYPE_WARNING,
                $this->config->translate('frontend_payment_not_confirmed_and_canceled'),
                "frontend_payment_not_confirmed_and_canceled",
                ['saveInSession' => true]);
            $this->session->unsetData();
            header('Location: ' . $this->database->getAbortUrl());
            exit();
        }
        if ($this->config->debugFrontend()) {
            $this->debug("Payment for '$paymentId' is not canceled. Continuing.", __FUNCTION__);
        }

        $reservedAmount = $summary->getReservedAmount();
        $chargedAmount = $retrievePaymentResponse->getPayment()->getSummary()->getChargedAmount();

        $this->debug("Checking reservedAmount and charged amount for payment ID '$paymentId': Reserved: '$reservedAmount', Charged: '$chargedAmount'", __FUNCTION__);

        if ($reservedAmount <= 0.0 && $chargedAmount <= 0.0) {
            $this->debug("Reserved amount and charged amount for '$paymentId' are (less than or equal to) 0. Aborting.", __FUNCTION__);
            Shop::Container()->getAlertService()->addAlert(
                Alert::TYPE_WARNING,
                $this->config->translate('frontend_payment_not_confirmed_and_canceled'),
                "frontend_payment_not_confirmed_and_canceled",
                ['saveInSession' => true]);
            // cannot cancel against nets without reservedAmount!
            $this->session->unsetData();
            header('Location: ' . $this->database->getAbortUrl());
            exit();
        }
        if ($this->config->debugFrontend()) {
            $this->debug("Reserved amount or charged amount for payment ID '$paymentId' is greater than 0. Continuing.", __FUNCTION__);
        }
        $this->session->setData("checkoutCompleted", true); // We can consider the checkout to be completed at this point, i.e. if the cancel the payment now, we may have to cancel the payment instead of terminating it!

        // Check the cart checksums
        $this->debug("Checking cart checksum for payment ID '$paymentId' ", __FUNCTION__);

        $cartChecksum = Cart::getChecksum($cart);
        $sessChecksum = $this->session->getData('wkChecksum');
        if ($cartChecksum !== $sessChecksum) {
            $this->debug("The cart checksum when returning for '$paymentId' does not match the cart checksum before being redirected. Aborting.", __FUNCTION__);
            Shop::Container()->getAlertService()->addAlert(
                Alert::TYPE_ERROR,
                Shop::Lang()->get('yourbasketismutating', 'checkout'),
                "yourbasketismutating",
                ['saveInSession' => true]);
            $this->error("Validating cart checksum failed. Possible fraud attempt or unexpected change of cart checksums due to plugins or other side effects. Cancelling payment ID '$paymentId'.", __FUNCTION__);
            if($reservedAmount > 0.0) {
                $this->orderController->cancelPayment($paymentId, $reservedAmount);
            }
            $this->session->unsetData();
            header('Location: ' . $this->database->getAbortUrl());
            exit();
        }
        if ($this->config->debugFrontend()) {
            $this->debug("The cart checksum when returning for '$paymentId' matches the cart checksum before being redirected. Continuing.", __FUNCTION__);
        }

        $this->debug("Checking stock levels for paymentId '$paymentId'. This may result in a redirect to the cart and a cancellation of the payment if products have gone out of stock.", __FUNCTION__);
        /*
         * Check stock and redirect on fail.
         * Cancel or terminate payment on hook 140 in HookController - this depends on the checkoutCompleted flag!
         */
        $cart->pruefeLagerbestaende();
        $this->debug("Checking stock levels for paymentId '$paymentId' passed.", __FUNCTION__);

        $orderAmount = $this->session->getData("orderAmount");
        $this->debug("Checking orderAmount for paymentId '$paymentId'", __FUNCTION__);
        if($reservedAmount !== $orderAmount && $chargedAmount !== $orderAmount) {
            $this->debug("The orderAmount for payment ID '$paymentId' matches neither the reservedAmount, nor the chargeAmount. Aborting.", __FUNCTION__);
            if($reservedAmount > 0.0) {
                $this->orderController->cancelPayment($paymentId, $reservedAmount);
            }
            if($chargedAmount > 0.0) {
                $this->config->sendMail("paymentWithoutOrder", ['paymentId' => $paymentId]);
            }
            $this->session->unsetData();
            header('Location: ' . $this->database->getAbortUrl());
            exit();
        }
        $orderIsAlreadyCharged = ($orderAmount === $chargedAmount);
        if ($this->config->debugFrontend()) {
            $this->debug("The orderAmount for payment ID '$paymentId' matches reservedAmount or the chargeAmount. Continuing.", __FUNCTION__);
        }
        $this->debug("The order for payment ID '$paymentId' is " . ($orderIsAlreadyCharged ? "already":"not yet") . " charged. Creating order in JTL NOW.", __FUNCTION__ );

        // Checks are completed - create the order now.
        $order = $this->finalizeOrder($paymentId, $retrievePaymentResponse);
        if (!$order) {
            $this->error("The order for payment ID '$paymentId' could not be created! Trying to cancel or terminate the payment. Informing merchant if order was already charged. Aborting.", __FUNCTION__ );
            /*
             * If finalization fails, cancel payment against Netseasy.
             */
            if($reservedAmount > 0.0) {
                $this->orderController->cancelPayment($paymentId, $reservedAmount);
            }
            if($chargedAmount > 0.0) {
                $this->config->sendMail("paymentWithoutOrder", ['paymentId' => $paymentId]);
            }
            Shop::Container()->getAlertService()->addAlert(
                Alert::TYPE_WARNING,
                $this->config->translate('frontend_payment_not_confirmed_and_canceled'),
                "frontend_payment_not_confirmed_and_canceled",
                ['saveInSession' => true]);
            header('Location: ' . $this->database->getAbortUrl());
            exit();
        }
        if ($this->config->debugFrontend()) {
            $this->debug("Order '$order->cBestellNr' was created successfully for payment ID '$paymentId'. Continuing.", __FUNCTION__);
        }

        // update payment reserved/charged amount and status for our own db table
        $update =  [];
        if ($orderIsAlreadyCharged) {
            if ($this->config->debugFrontend()) {
                $this->debug("Payment ID '$paymentId' was already charged, setting status to charged and adding incoming payment based on charge objects in the payment and charged amount in the summary.", __FUNCTION__);
            }
            $update['chargedAmount'] = $chargedAmount;
            $update['reservedAmount'] = $chargedAmount; // also set reserved amount to fully charged amount because that is implied.
            $update['status'] = Config::PAYMENT_STATUS_CHARGED;
            // Set incoming payment for JTL-Wawi
            $charges = $retrievePaymentResponse->getPayment()->getCharges();
            if(empty($charges)) {
                $this->error("The order '$order->cBestellNr' for payment ID '$paymentId' is charged but we did not receive any charges to set the incoming payment for JTL-Wawi.", __FUNCTION__);
            } else {
                /** @var Charge $retrievedCharge */
                $retrievedCharge = $charges[0];
                $incomingPayment = new \stdClass();
                $incomingPayment->kBestellung = $order->kBestellung;
                $incomingPayment->chargeId = $retrievedCharge->getChargeId();
                $incomingPayment->paymentId = $paymentId;
                $incomingPayment->chargedAmount = $chargedAmount;
                $incomingPayment->currency = $retrievePaymentResponse->getPayment()->getOrderDetails()->getCurrency();
                $this->orderController->setPaymentInformation($incomingPayment);
            }
        } else {
            if ($this->config->debugFrontend()) {
                $this->debug("Payment ID '$paymentId' was not yet charged, setting reserved amount and status to reserved.", __FUNCTION__);
            }
            $update['reservedAmount'] = $reservedAmount;
            $update['status'] = Config::PAYMENT_STATUS_RESERVED;
        }
        $this->database->prepareUpdateOrder($paymentId, (object) $update, true);


        if(!$orderIsAlreadyCharged && $this->config->getChargeType() === Config::PAYMENT_CHARGE_IMMEDIATE) {
            if ($this->config->debugFrontend()) {
                $this->debug("Payment ID '$paymentId' was not yet charged, but we are set to immediately charge it now. Performing chargePayment call NOW.", __FUNCTION__);
            }
            /*
             * Charge the payment if not charged and the charge mode is set to "immediately".
             */
            $charge = $this->orderController->chargePayment($paymentId, $reservedAmount);

            // If we get an error we still have the order and should not cancel the payment.
            if (isset($charge, $charge->error) && $charge->error) {
                $this->error("Failed to charge payment ID '$paymentId' immediately because of the following error: " . ($charge->message ?? 'unknown') . ". Informing customer but still finishing order.", __FUNCTION__);
                // Add a warning for the customer - but live with charge not having gone through.
                Shop::Container()->getAlertService()->addAlert(
                    Alert::TYPE_WARNING,
                    $this->config->translate('frontend_payment_charge_failed'),
                    "frontend_payment_charge_failed",
                    ['saveInSession' => true]);
            }
        }

        $tBestellId = Shop::Container()->getDB()->select('tbestellid', 'kBestellung', (int) $order->kBestellung);
        if (!empty($tBestellId)) {
            if ($this->config->debugFrontend()) {
                $this->debug("Unsetting session data right before displaying Thank You page, then redirecting user to Thank You page.");
            }
            $this->session->unsetData();
            header('Location: ' . Shop::Container()->getLinkService()->getStaticRoute('bestellabschluss.php', true, true) . '?i=' . $tBestellId->cId);
            exit();
        }
        // We should not get here under normal circumstances - but better be safe than sorry.
        $this->error('Critical error: UID was not set or found for order "' . $order->cBestellNr . '". Customer could not be redirected to order completion page. Displaying Fail Safe Message instead.');
        $this->failSafe($order);

        // Done
    }

    /**
     * finalizeOrder
     * @param $paymentIds
     * @param $retrievePaymentResponse
     * @return Bestellung|null
     */
    private function finalizeOrder($paymentId, $retrievePaymentResponse): ?Bestellung
    {
        $this->debug("Finalizing JTL order", __FUNCTION__);
        if ($this->config->isShopAtLeast52()) {
            $orderHandler = new \JTL\Checkout\OrderHandler(
                Shop::Container()->getDB(),
                Frontend::getCustomer(),
                Frontend::getCart()
            );
            $orderFinalized = $orderHandler->finalizeOrder();
        } else {
            /** benötigt für finalisiereBestellung() */
            require_once PFAD_ROOT . PFAD_INCLUDES . 'bestellabschluss_inc.php';
            /** @noinspection PhpDeprecationInspection */
            $orderFinalized = finalisiereBestellung();
        }
        //check if order was successfully created
        if (!((int) $orderFinalized->kBestellung > 0)) {
            return null;
        }

        /* Update Order ID */
        $this->orderController->updateReference($paymentId, $orderFinalized->cBestellNr);
        /* insert order in plugin database */
        $insert = (object) [];
        $insert->paymentId = $paymentId;
        $insert->kBestellung = $orderFinalized->kBestellung;
        $insert->cBestellNr = $orderFinalized->cBestellNr;
        $insert->total = $retrievePaymentResponse->getPayment()->getOrderDetails()->getAmount();
        $insert->currency = $retrievePaymentResponse->getPayment()->getOrderDetails()->getCurrency();
        $insert->status = Config::PAYMENT_STATUS_PENDING;
        $this->database->prepareInsertOrder($insert, true);

        return $orderFinalized;
    }

    private function failSafe(Bestellung $order): void 
    {
        try {
            $this->error('Failsafe mechanism was triggered for order: ' . print_r($order, true), __CLASS__);
            require_once PFAD_ROOT . PFAD_INCLUDES . 'bestellabschluss_inc.php';
            // would be done by bestellabschluss.php
            if($this->config->isShopAtLeast52()) {
                /** @noinspection PhpUndefinedClassInspection - OrderHandler exists from Shop 5.2.0-beta onwards */
                $orderHandler = new OrderHandler(Shop::Container()->getDB(), Frontend::getCustomer(), Frontend::getCart());
                $orderHandler->saveUploads($order);
            } else {
                /** @noinspection PhpDeprecationInspection */
                speicherUploads($order);
            }
            // this is basically Frontend->cleanUp, but we do not want to trigger the session constructor
            if (isset($_SESSION['Kunde']->nRegistriert) && (int)$_SESSION['Kunde']->nRegistriert === 0) {
                unset($_SESSION['Kunde']);
            }
            unset(
                $_SESSION['Zahlungsart'],
                $_SESSION['Warenkorb'],
                $_SESSION['Versandart'],
                $_SESSION['Lieferadresse'],
                $_SESSION['VersandKupon'],
                $_SESSION['NeukundenKupon'],
                $_SESSION['Kupon'],
                $_SESSION['GuthabenLocalized'],
                $_SESSION['Bestellung'],
                $_SESSION['Warenkorb'],
                $_SESSION['IP'],
                $_SESSION['kommentar']
            );
            $_SESSION['Warenkorb'] = new Cart();
            // delete persisted cart
            $oWarenkorbPers = new PersistentCart($_SESSION['Kunde']->kKunde ?? 0);
            $oWarenkorbPers->entferneAlles();
        } catch (Exception $e) {
            $this->error('Failsafe mechanism encountered an exception: ' . print_r($e, true), __CLASS__);
        }
        Shop::Container()->getAlertService()->addAlert(
            Alert::TYPE_WARNING,
            $this->config->translate('frontend_order_failsafe'),
            "frontend_order_failsafe",
            ['saveInSession' => true]);
        header('Location: ' . Shop::getURL(true));
        exit();
    }
}
