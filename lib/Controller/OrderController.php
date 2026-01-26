<?php declare(strict_types=1);


namespace Plugin\s360_netseasy_shop5\lib\Controller;

use JTL\Alert\Alert;
use JTL\Cart\CartHelper;
use JTL\Shop;
use JTL\Cart\Cart;
use JTL\Services\JTL\LinkService;
use JTL\Cart\CartItem;
use JTL\Helpers\Tax;
use JTL\Helpers\Text;
use JTL\Checkout\Bestellung;
use JTL\Session\Frontend;
use JTL\Plugin\Payment\Method;

use Plugin\s360_netseasy_shop5\lib\Config;
use Plugin\s360_netseasy_shop5\lib\Database;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Operation\ChargePaymentResponse;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Operation\RefundChargeResponse;
use Plugin\s360_netseasy_shop5\lib\Session;
use Plugin\s360_netseasy_shop5\lib\Utils;
use Plugin\s360_netseasy_shop5\lib\OrderItemExtended;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\APIClient;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\OrderItem;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Operation\UpdateReferenceInformationRequest;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Operation\RetrievePaymentRequest;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Operation\RetrievePaymentResponse;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Operation\ChargePaymentRequest;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Operation\RefundChargeRequest;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Operation\CancelPaymentRequest;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Operation\TerminatePaymentRequest;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Operation\CancelPendingRefundRequest;

use Plugin\s360_netseasy_shop5\lib\Service\PaymentService;

/**
 * Class OrderController
 * Controls all order actions.
 */
class OrderController
{

    use Utils;

    private static $instance;

    public static function getInstance(): OrderController
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }


    protected Config $config;
    protected Database $database;
    protected Session $session;
    private APIClient $client;
    protected PaymentService $paymentService;

    protected function __construct()
    {
        $this->config = Config::getInstance();
        $this->database = Database::getInstance();
        $this->session = Session::getInstance();
        $this->client = new APIClient($this->config->getApiConfig());
        $this->paymentService = new PaymentService($this);
    }

    public function getPaymentService(): PaymentService
    {
        return $this->paymentService;
    }

    public function checkForBasketChanges(): void
    {
        $this->debug("Checking basket", __FUNCTION__);
        Frontend::getCart()->loescheDeaktiviertePositionen();
        $wkChecksum = Cart::getChecksum(Frontend::getCart());
        $this->session->setData('wkChecksum', $wkChecksum);
        if (!empty(Frontend::getCart()->cChecksumme) && $wkChecksum !== Frontend::getCart()->cChecksumme) {
            if (!Frontend::getCart()->posTypEnthalten(C_WARENKORBPOS_TYP_ARTIKEL)) {
                CartHelper::deleteAllSpecialItems();
            }
            Shop::Container()->getAlertService()->addAlert(Alert::TYPE_ERROR, Shop::Lang()->get('yourbasketismutating', 'checkout'), "yourbasketismutating", ['saveInSession' => true]);
            header('Location: ' . LinkService::getInstance()->getStaticRoute('warenkorb.php'), true, 303);
            exit;
        }
    }

    public function checkForCurrencyChanges(): void
    {
        $this->debug("Checking currency", __FUNCTION__);
        if (!$this->config->isSupportedCurrency($this->session->getCurrency())) {
            Shop::Container()->getAlertService()->addAlert(Alert::TYPE_ERROR, $this->config->translate('frontend_novalidcurrency'), "frontend_novalidcurrency", ['saveInSession' => true]);
            $this->redirectOnError();
        }
    }

    public function createAccountBalanceItem(float $balance, $extend = false): OrderItem
    {
        $data = [
            "reference" => "useCredit",
            "name" => Shop::Lang()->get('useCredit', 'account data'),
            "quantity" => 1,
            "originalQuantity" => 1,
            "unit" => "pcs",
            "taxRate" => 0,
            "taxAmount" => 0
        ];
        if ($extend) {
            $item = new OrderItemExtended($data);
        } else {
            $item = new OrderItem($data);
        }
        $item->setUnitPrice($balance);
        $item->setNetTotalAmount($balance);
        $item->setGrossTotalAmount($balance);
        return $item;
    }

    /**
     * Update reference information
     * @param $paymentId
     * @param $reference
     * @return bool
     */
    public function updateReference($paymentId, $reference)
    {
        try {
            $this->debug("Start updating reference " . $reference . " for " . $paymentId, __FUNCTION__);
            $updateReferenceRequest = new UpdateReferenceInformationRequest($paymentId);
            $checkoutUrl = $this->session->getData("checkoutUrl");
            $updateReferenceRequest->setCheckoutUrl($checkoutUrl);
            $updateReferenceRequest->setReference($reference);

            return $this->client->handle($updateReferenceRequest);
        } catch (\Exception $ex) {
            $this->error("Payment " . $paymentId . " could not be updated. " . $ex->getMessage(), __FUNCTION__);
            return false;
        }
    }

    /**
     * Retrieve payment
     * @param $paymentId
     * @return RetrievePaymentResponse|object|null
     */
    public function retrievePayment($paymentId)
    {
        try {
            $this->debug("Start retrieving payment for " . $paymentId, __FUNCTION__);
            $retrievePaymentRequest = new RetrievePaymentRequest($paymentId);
            /** @var RetrievePaymentResponse $retrievePaymentResponse */
            $retrievePaymentResponse = $this->client->handle($retrievePaymentRequest);
            return $retrievePaymentResponse;
        } catch (\Exception $ex) {
            $message = "Payment " . $paymentId . " could not be retrieved " . $ex->getMessage();
            $this->error($message, __FUNCTION__);
        }
    }

    /**
     * Charge payment
     * @param $paymentId
     * @param $amount
     * @param $orderItems
     * @return object|null - the return value is an object if there are errors, else it is null
     */
    public function chargePayment($paymentId, $amount, $orderItems = null)
    {
        $update = (object) [];
        try {
            $this->debug("Start charging payment for " . $paymentId . " amount: " . $amount . " orderItems: " . print_r($orderItems, true), __FUNCTION__);
            $chargePaymentRequest = new ChargePaymentRequest($paymentId);
            $chargePaymentRequest->setAmount($amount);
            if (!empty($orderItems)) {
                $chargePaymentRequest->setOrderItems($orderItems);
            }
            /** @var ChargePaymentResponse $chargePaymentResponse */
            $chargePaymentResponse = $this->client->handle($chargePaymentRequest);
            if ($chargePaymentResponse) {
                $this->debug("Payment " . $paymentId . " charged on chargeId " . $chargePaymentResponse->getChargeId(), __FUNCTION__);

                $dbPayment = $this->database->selectOrderByPaymentId($paymentId);
                if($dbPayment !== null) {
                    $update->chargedAmount = (float)$dbPayment->chargedAmount + $amount;
                    if ((float)$dbPayment->reservedAmount === $amount) {
                        //fullCharge performed
                        $update->chargeId = $chargePaymentResponse->getChargeId();
                    }
                    $update->status = Config::PAYMENT_STATUS_CHARGED;

                    $charge = (object)[];
                    $charge->kBestellung = $dbPayment->kBestellung;
                    $charge->chargeId = $chargePaymentResponse->getChargeId();
                    $charge->paymentId = $paymentId;
                    $charge->chargedAmount = $amount;
                    $charge->currency = $dbPayment->currency;
                    $this->setPaymentInformation($charge);

                    $this->database->prepareInsertCharge($chargePaymentResponse->getChargeId(), true);
                    $this->database->prepareUpdateOrder($paymentId, $update, true);
                }
            }
            return null;
        } catch (\Exception $ex) {
            $update->status = Config::PAYMENT_STATUS_CHARGE_FAILED;
            $message = "Payment " . $paymentId . " could not be charged: " . $ex->getMessage();
            $this->error($message, __FUNCTION__);
            $this->database->prepareUpdateOrder($paymentId, $update, true);
        }
    }


    public function refundPayment($paymentId, $chargeId, $amount, $orderItems = null)
    {
        //update refunded charge
        $update = (object) [];
        $result = new \stdClass();
        try {
            $this->debug("Start refunding " . $amount . " on chargeId " . $chargeId . " for paymentId " . $paymentId . " orderItems: " . print_r($orderItems, true), __FUNCTION__);
            $refundChargeRequest = new RefundChargeRequest($chargeId);
            $refundChargeRequest->setAmount($amount);
            if (!empty($orderItems)) {
                $refundChargeRequest->setOrderItems($orderItems);
            }

            /** @var RefundChargeResponse $refundChargeResonse */
            $refundChargeResonse = $this->client->handle($refundChargeRequest);
            if ($refundChargeResonse) {
                $this->debug("Successully refunded " . $amount . " on chargeId " . $chargeId . ". RefundId: " . $refundChargeResonse->getRefundId(), __FUNCTION__);
                $update->status = Config::PAYMENT_STATUS_REFUND_INITIATED;
                $update->chargeId = "";
                $this->database->prepareInsertRefund($refundChargeResonse->getRefundId(), $chargeId, true);
            }
            $result->success = true;
        } catch (\Exception $ex) {
            $update->status = Config::PAYMENT_STATUS_REFUND_FAILED;
            $message = "Refund failed on paymentId " . $paymentId . " / chargeId " . $chargeId . " Amount: " . $amount ." ErrorMessage:" . $ex->getMessage();
            $this->error($message, __FUNCTION__);
            $result->error = true;
            $result->message = $message;
        }
        $this->database->prepareUpdateOrder($paymentId, $update, true);
        return $result;
    }

    public function cancelPayment($paymentId, $amount)
    {
        //update canceled payment
        $update = (object) [];
        $result = new \stdClass();
        try {
            $this->debug("Start cancelling " . $amount . " for paymentId " . $paymentId, __FUNCTION__);
            $cancelPaymentRequest = new CancelPaymentRequest($paymentId);
            $cancelPaymentRequest->setAmount($amount);
            $cancelPaymentResponse = $this->client->handle($cancelPaymentRequest);
            if ($cancelPaymentResponse) {
                $this->debug("Payment cancelled " . $paymentId, __FUNCTION__);
            }
            $update->status = Config::PAYMENT_STATUS_CANCELLED;
            $result->success = true;
        } catch (\Exception $ex) {
            $update->status = Config::PAYMENT_STATUS_CANCEL_FAILED;
            $message = "Payment " . $paymentId . " could not be cancelled. " . $ex->getMessage();
            $this->error($message, __FUNCTION__);
            $result->error = true;
            $result->message = $message;
        }
        if (!empty($update)) {
            $this->database->prepareUpdateOrder($paymentId, $update, true);
        }
        return $result;
    }

    public function cancelPendingRefund($refundId)
    {
        $result = new \stdClass();
        try {
            $this->debug("Start canceling pending refund for refundId " . $refundId, __FUNCTION__);
            $cancelPendingRefundRequest = new CancelPendingRefundRequest($refundId);
            $cancelPendingRefundResponse = $this->client->handle($cancelPendingRefundRequest);
            if ($cancelPendingRefundResponse) {
                $this->debug("Refund cancelled for refundId " . $refundId, __FUNCTION__);
            }
            $result->success = true;
        } catch (\Exception $ex) {
            $message = "Refund for refundId " . $refundId . " could not be cancelled. " . $ex->getMessage();
            $this->error($message, __FUNCTION__);
            $result->error = true;
            $result->message = $message;
        }
        return $result;
    }

    public function terminatePayment($paymentId): void
    {
        try {
            $this->debug("Start terminating paymentId " . $paymentId, __FUNCTION__);
            $terminatePaymentRequest = new TerminatePaymentRequest($paymentId);
            $terminatePaymentResponse = $this->client->handle($terminatePaymentRequest);
            if ($terminatePaymentResponse) {
                $this->debug("Payment terminated " . $paymentId, __FUNCTION__);
            }
        } catch (\Exception $ex) {
            $this->error("Payment " . $paymentId . " could not be terminated. " . $ex->getMessage(), __FUNCTION__);
        }
    }

    public function setPaymentInformation($dbPayment): void
    {
        $this->debug("Setting payment information for kBestellung " . $dbPayment->kBestellung, __FUNCTION__);
        $jtlOrder = new Bestellung((int) $dbPayment->kBestellung, true);
        if ((int) $jtlOrder->kBestellung > 0) {
            // NETS-81: We only set the payment ID as transaction ID, to allow batch handling and because it is the only available reference value for the merchant (charge ID is not visible to merchants in the payment portal)
            $cHinweis = $dbPayment->paymentId;
            $payment = [
                'fBetrag' => $dbPayment->chargedAmount,
                'cISO' => $dbPayment->currency,
                'dZeit' => $this->now(),
                'cHinweis' => $cHinweis
            ];
            $this->debug("Adding incoming payment " . print_r($payment, true), __FUNCTION__);

            $method = new Method($this->config->getModulID());
            $method->addIncomingPayment($jtlOrder, (object) $payment);
        } else {
            $this->error("Incoming payment for charged order could not be set. kBestellung " . $dbPayment->kBestellung . "not found!", __FUNCTION__);
        }
    }

    public function createNetsEasyOrderItem(CartItem $pos, float &$cumulatedDelta, float &$cumulatedDeltaNet, $extend = false): OrderItem
    {
        $name = $pos->cName;
        if (\is_array($name)) {
            $lang = Frontend::getInstance()->getLanguage();
            $name = $name[$lang->getIso()];
        }
        $_name = Text::convertUTF8($name);

        if (Frontend::get("conversionFactor") !== null) {
            $conversionFactor = Frontend::get("conversionFactor");
        } else {
            $conversionFactor = Frontend::getCurrency()->getConversionFactor();
        }
        $pos->fPreis *= $conversionFactor;

        // !NOTE: JTL distributes its rounding errors of the total basket sum to the cart positions,
        // so we have to do the same ...
        $grossAmount = Tax::getGross($pos->fPreis * $pos->nAnzahl, (float) $pos->fMwSt, 12);
        $netAmount = $pos->fPreis * $pos->nAnzahl;
        $roundedGrossAmount = Tax::getGross($pos->fPreis * $pos->nAnzahl + $cumulatedDelta, (float) $pos->fMwSt, 4); // set to 4 because of rounding issues
        $roundedNetAmount = \round($pos->fPreis * $pos->nAnzahl + $cumulatedDeltaNet, 4); // set to 4 because of rounding issues
        $cumulatedDelta += ($grossAmount - $roundedGrossAmount);
        $cumulatedDeltaNet += ($netAmount - $roundedNetAmount);

        if ($roundedNetAmount === -0.0) {
            $roundedNetAmount = 0;
        }

        $data = [
            "reference" => $pos->kArtikel > 0 ? $pos->cArtNr : $_name,
            "name" => $_name,
            "quantity" => $pos->nAnzahl,
            "unit" => (!empty($pos->cEinheit)) ? $pos->cEinheit : "pcs",
        ];

        if ($extend) {
            $data["originalQuantity"] = $pos->nAnzahl;
            $item = new OrderItemExtended($data);
        } else {
            $item = new OrderItem($data);
        }
        $item->setNetTotalAmount($roundedNetAmount);
        $item->setUnitPrice((float) $pos->fPreis);
        $item->setTaxRate((float) $pos->fMwSt);
        $item->setTaxAmount($roundedGrossAmount - $roundedNetAmount);
        $item->setGrossTotalAmount($roundedGrossAmount);

        return $item;
    }

    public function hookChargePayment($jtlOrder): void
    {
        $dbPayment = $this->database->selectOrder($jtlOrder->kBestellung);
        if (empty($dbPayment)) {
            $this->debug('No Payment for kBestellung:' . $jtlOrder->kBestellung . ' found in Plugin Database. Ignoring.', __FUNCTION__);
            return;
        }

        $this->debug('Start handling charge for paymentId: ' . $dbPayment->paymentId . ' Data:' . print_r($dbPayment, true), __FUNCTION__);

        /**
         * Payment has to be in reserved state for charging
         * except charge failed in order to charge again
         */
        $status = $dbPayment->status;
        if ($status !== Config::PAYMENT_STATUS_RESERVED && $status !== Config::PAYMENT_STATUS_CHARGE_FAILED) {
            $this->debug('Skipping charge for paymentId: ' . $dbPayment->paymentId . ' Order/Payment state ' . $status . ' for cBestellNr ' . $dbPayment->cBestellNr . ' is not ' . Config::PAYMENT_STATUS_RESERVED . ' and not ' . Config::PAYMENT_STATUS_CHARGE_FAILED);
            return;
        }

        $mode = $this->config->getChargeType();
        $cStatus = (int) $jtlOrder->cStatus;
        if ($this->isChargeable($mode, $cStatus)) {
            $this->debug('Charging paymentId:' . $dbPayment->paymentId, __FUNCTION__);
            $charge = $this->chargePayment($dbPayment->paymentId, (float) $dbPayment->reservedAmount);
            if(isset($charge, $charge->error) && $charge->error) {
                $this->error("Failed to charge order '{$dbPayment->cBestellNr}' on shipping. Please handle manually in NetsEasy!", __FUNCTION__);
                $this->config->sendMail("notcharged", [
                    'paymentId' => $dbPayment->paymentId,
                    'cBestellNr' => $dbPayment->cBestellNr
                ]);
            }
        }

        if ($this->isOnManualShippment($mode, $cStatus)) {
            $this->debug('Sending info mail on shipping without payment to remind merchant of manual capture.', __FUNCTION__);
            $this->config->sendMail("notcharged", [
                'paymentId' => $dbPayment->paymentId,
                'cBestellNr' => $dbPayment->cBestellNr
            ]);
        }
    }

    /**
     * Determine if payment is chargeable
     * @param $mode - operation mode of the plugin
     * @param $cStatus - JTL order state
     * @param $status - netsEasy order state
     * @return bool
     */
    private function isChargeable($mode, $cStatus): bool
    {
        $this->debug('ChargeType:' . $mode . ' | ShippingState: ' . $cStatus, __FUNCTION__);
        if ($this->isOnCompleteShippment($mode, $cStatus) || $this->isOnPartialShippment($mode, $cStatus)) {
            return true;
        }
        return false;
    }

    /**
     * Determine if an unpaid order is send
     * @param $mode - operation mode of the plugin
     * @param $cStatus - JTL order state
     * @return bool
     */
    private function isOnManualShippment($mode, $cStatus): bool
    {
        $this->debug(($mode === Config::PAYMENT_CHARGE_MANUAL && ($cStatus === BESTELLUNG_STATUS_VERSANDT || $cStatus === BESTELLUNG_STATUS_TEILVERSANDT)) ? 'true' : 'false', __FUNCTION__);
        return ($mode === Config::PAYMENT_CHARGE_MANUAL && ($cStatus === BESTELLUNG_STATUS_VERSANDT || $cStatus === BESTELLUNG_STATUS_TEILVERSANDT));
    }

    /**
     * Determine if order status matches plugin operation mode (complete shipment)
     * @param $mode
     * @param $cStatus
     * @return bool
     */
    private function isOnCompleteShippment($mode, $cStatus): bool
    {
        $this->debug(($mode === Config::PAYMENT_CHARGE_COMPLETE_SHIPMENT && $cStatus === BESTELLUNG_STATUS_VERSANDT) ? 'true' : 'false', __FUNCTION__);
        return ($mode === Config::PAYMENT_CHARGE_COMPLETE_SHIPMENT && $cStatus === BESTELLUNG_STATUS_VERSANDT);
    }

    /**
     * Determine if order status matches plugin operation mode (partial shipment)
     * @param $mode
     * @param $cStatus
     * @return bool
     */
    private function isOnPartialShippment($mode, $cStatus): bool
    {
         $this->debug(($mode === Config::PAYMENT_CHARGE_FIRST_SHIPMENT && ($cStatus === BESTELLUNG_STATUS_TEILVERSANDT || $cStatus === BESTELLUNG_STATUS_VERSANDT)) ? 'true' : 'false', __FUNCTION__);
         return ($mode === Config::PAYMENT_CHARGE_FIRST_SHIPMENT && ($cStatus === BESTELLUNG_STATUS_TEILVERSANDT || $cStatus === BESTELLUNG_STATUS_VERSANDT));
    }

}
