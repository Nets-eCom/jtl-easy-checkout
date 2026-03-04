<?php
declare(strict_types=1);

namespace Plugin\s360_netseasy_shop5\lib\Controller;

use JTL\Shop;
use Plugin\s360_netseasy_shop5\lib\Config;
use Plugin\s360_netseasy_shop5\lib\Database;
use Plugin\s360_netseasy_shop5\lib\Utils;

/**
 * Description of WebhookController
 *
 */
class WebhookController {

    use Utils;

    /**
     *
     * @var Config
     */
    private Config $config;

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
        $this->database = Database::getInstance();
        $this->orderController = OrderController::getInstance();
    }

    public static function getApiHash(string $apiKey): string 
    {
        return substr(hash("sha256", $apiKey), 0, 32);
    }

    public function webhook(): void 
    {
        $header = getallheaders();
        $apiHash = self::getApiHash($this->config->getApiKey());
        if (!\is_array($header) || $apiHash !== $header['Authorization']) {
            if ($this->config->debugFrontend()) {
                $this->debug("Webhook response could not be verified. Unauthorized");
            }
            http_response_code(401);
            exit();
        }

        $body = file_get_contents("php://input");

        $notification = json_decode($body);
        if (json_last_error()) {
            if ($this->config->debugFrontend()) {
                $this->error("JSON Error while receiving event: " . json_last_error_msg(), __FUNCTION__);
            }
            http_response_code(500);
            exit();
        }

        if ($this->config->debugFrontend()) {
            $this->debug("Incoming event: " . $notification->event . " Data: " . print_r($notification, true), __FUNCTION__);
        }

        // Check if the event is already known.
        if ($this->database->findNotificationById($notification->id) !== null) {
            if ($this->config->debugFrontend()) {
                $this->debug("Event with id '$notification->id' was received before. Ignoring.", __FUNCTION__);
            }
            http_response_code(200);
            exit();
        }
        if ($this->config->debugFrontend()) {
            $this->debug("Event with id '$notification->id' is not known. Handling it.", __FUNCTION__);
        }

        $dbPayment = null;
        if ($notification->event !== Config::WEBHOOK_PAYMENT_CHECKOUT_COMPLETED) {
            $dbPayment = $this->database->selectOrderByPaymentId($notification->data->paymentId);
            if (empty($dbPayment)) {
                $this->debug("Event with id '$notification->id': Order not found in plugin database for paymentId: '{$notification->data->paymentId}'.", __FUNCTION__);
                http_response_code(404);
                exit();
            }
            $this->debug("Found corresponding order/payment in plugin database for paymentId '{$notification->data->paymentId}'. Starting handling.", __FUNCTION__);
        }

        switch ($notification->event) {
            case Config::WEBHOOK_PAYMENT_CHECKOUT_COMPLETED:
                // Nothing to do but save the event to the database.
                $this->debug("Received " . Config::WEBHOOK_PAYMENT_CHECKOUT_COMPLETED . " for paymentId '{$notification->data->paymentId}'. Saving it to plugin database.", __FUNCTION__);
                break;

            case Config::WEBHOOK_PAYMENT_REFUND_COMPLETED:
                $refundedAmountWh = (float)(((int)$notification->data->amount->amount) / 100);
                $refundedAmountDb = (float)$dbPayment->refundedAmount;
                $update = (object)[];
                $update->refundedAmount = $refundedAmountDb + $refundedAmountWh;
                $this->database->prepareUpdateOrder($notification->data->paymentId, $update, true);

                $this->updatePaymentStatus($notification->data->paymentId, Config::PAYMENT_STATUS_REFUNDED);
                $this->debug("Event with id '$notification->id': Event '{$notification->event}' received. Refund completed for paymentId '{$notification->data->paymentId}' and refundId '{$notification->data->refundId}'", __FUNCTION__);
                break;

            case Config::WEBHOOK_PAYMENT_CHARGE_CREATED2:
                // already full charged?
                if ($dbPayment->chargedAmount === $dbPayment->reservedAmount) {
                    $this->debug("Event with id '$notification->id': Event '{$notification->event}' received. Payment was already completely charged for paymentId '{$notification->data->paymentId}'. Ignoring event.", __FUNCTION__);
                    break;
                }
                //chargeId exists in db?
                $recordExists = $this->database->selectRefunds($notification->data->chargeId, true); // [sic] Works as intended. This actually selects charges without regard of refunds assigned to them.
                if (!empty($recordExists)) {
                    $this->debug("Event with id '$notification->id': Event '{$notification->event}' received. Charge was already performed for paymentId '{$notification->data->paymentId}' with chargeId '{$notification->data->chargeId}'. Ignoring event.", __FUNCTION__);
                    break;
                }

                $chargedAmountWh = (float)(((int)$notification->data->amount->amount) / 100);
                $chargedAmountDb = (float)$dbPayment->chargedAmount;
                $reservedAmountDb = (float)$dbPayment->reservedAmount;
                $update = (object)[];

                // Check if fullCharge was performed in netsEasy Backend
                if ($chargedAmountDb === 0.0 && $chargedAmountWh === $reservedAmountDb) {
                    $update->chargeId = $notification->data->chargeId;
                }
                $update->chargedAmount = $chargedAmountDb + $chargedAmountWh;
                $this->database->prepareUpdateOrder($notification->data->paymentId, $update, true);

                //Zahlungseingang setzen
                $charge = (object)[];
                $charge->kBestellung = $dbPayment->kBestellung;
                $charge->chargeId = $notification->data->chargeId ?? '';
                $charge->paymentId = $notification->data->paymentId ?? '';
                $charge->chargedAmount = $chargedAmountWh;
                $charge->currency = $dbPayment->currency;
                $this->orderController->setPaymentInformation($charge);

                $this->updatePaymentStatus($notification->data->paymentId, Config::PAYMENT_STATUS_CHARGED);
                $this->debug("Event with id '$notification->id': Event '{$notification->event}' received. Charge created and incoming payment set successfully for paymentId '{$notification->data->paymentId}'.", __FUNCTION__);
                break;

            case Config::WEBHOOK_PAYMENT_CANCEL_CREATED:
                $this->updatePaymentStatus($notification->data->paymentId, Config::PAYMENT_STATUS_CANCELLED);
                $this->debug("Event with id '$notification->id': Event '{$notification->event}' received. Payment was cancelled for paymentId '{$notification->data->paymentId}'.", __FUNCTION__);
                break;

            case Config::WEBHOOK_PAYMENT_REFUND_INITIATED2:
                $recordExists = $this->database->selectRefund($notification->data->refundId);
                if (empty($recordExists)) {
                    //update charges table refundId and paymentId
                    $this->database->prepareInsertRefund($notification->data->refundId, $notification->data->chargeId, true);
                    $this->debug("Event with id '$notification->id': Event '{$notification->event}' received. Saved refundId '{$notification->data->refundId}' for chargeId '{$notification->data->chargeId}' and paymentId '{$notification->data->paymentId}'." , __FUNCTION__);
                } else {
                    $this->debug("Event with id '$notification->id': Event '{$notification->event}' received. RefundId '{$notification->data->refundId}' for chargeId '{$notification->data->chargeId}' and paymentId '{$notification->data->paymentId}' is already known. Skipping saving to database.", __FUNCTION__);
                }

                $update = (object)[];
                $update->status = Config::PAYMENT_STATUS_REFUND_INITIATED;
                $update->chargeId = ""; // TODO LATER: Check why the charge ID is being removed from the payment here. Maybe because only the "currently in progress" charge should be in that table.
                $this->database->prepareUpdateOrder($notification->data->paymentId, $update, true);
                $this->debug("Event with id '$notification->id': Event '{$notification->event}' received. Payment status was updated for paymentId '{$notification->data->paymentId}'.", __FUNCTION__);
                break;

            //failures error
            case Config::WEBHOOK_PAYMENT_CHARGE_FAILED:
                $this->updatePaymentStatus($notification->data->paymentId, Config::PAYMENT_STATUS_CHARGE_FAILED);
                // send error mail - only if the order was in a shipped state, else we assume the order will not be sent out anyway as long as no payment is incoming.
                $jtlOrder = Shop::Container()->getDB()->select('tbestellung', 'kBestellung', (int)$dbPayment->kBestellung);
                if (!empty($jtlOrder) && ((int)$jtlOrder->cStatus === (int)BESTELLUNG_STATUS_VERSANDT || (int)$jtlOrder->cStatus === (int)BESTELLUNG_STATUS_TEILVERSANDT)) {
                    // Add information on which order this applies to!
                    $this->config->sendMail("charge", [
                        'paymentId' => $dbPayment->paymentId,
                        'cBestellNr' => $dbPayment->cBestellNr
                    ]);
                    // log error
                    $this->error("Event with id '$notification->id': Event '{$notification->event}' received for order with cBestellNr: '{$dbPayment->cBestellNr}' which is in a (partially) shipped state. Please check payment details for paymentId '{$notification->data->paymentId}' as well as incoming payments in NetsEasy and JTL Wawi.", __FUNCTION__);
                }
                // log as debug if the order was not shipped
                $this->debug("Event with id '$notification->id': Event '{$notification->event}' for order with cBestellNr: '{$dbPayment->cBestellNr}'. Please check payment details for paymentId '{$notification->data->paymentId}' as well as incoming payments in NetsEasy and JTL Wawi.", __FUNCTION__);

                break;

            case Config::WEBHOOK_PAYMENT_REFUND_FAILED:
                $this->updatePaymentStatus($notification->data->paymentId, Config::PAYMENT_STATUS_REFUND_FAILED);
                //send error mail
                $this->config->sendMail("refund", [
                    'paymentId' => $dbPayment->paymentId,
                    'refundId' => $notification->data->refundId,
                    'cBestellNr' => $dbPayment->cBestellNr
                ]);
                //log error
                $this->error("Event with id '$notification->id': Event '{$notification->event}'. The refund for order with cBestellNr: '{$dbPayment->cBestellNr}' failed. Please check payment details for paymentId '{$notification->data->paymentId}'", __FUNCTION__);
                break;

            case Config::WEBHOOK_PAYMENT_CANCEL_FAILED:
                $this->updatePaymentStatus($notification->data->paymentId, Config::PAYMENT_STATUS_CANCEL_FAILED);
                //log error
                $this->error("Event with id '$notification->id': Event '{$notification->event}' received for order with cBestellNr: '{$dbPayment->cBestellNr}'. Please check payment details for paymentId '{$notification->data->paymentId}'.", __FUNCTION__);
                break;
        }
        // Insert Event into database, *including* all raw data.
        $this->database->prepareInsertNotification($notification, true);
        http_response_code(200);
        exit();
    }

    private function updatePaymentStatus($paymentId, $status): void 
    {
        $this->database->prepareUpdateOrder($paymentId, (object)["status" => $status], true);
    }
}
