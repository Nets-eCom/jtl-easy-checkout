<?php 
declare(strict_types=1);

namespace Plugin\s360_netseasy_shop5\lib\Controller;

use JTL\Plugin\PluginInterface;
use JTL\Shop;
use JTL\Checkout\Bestellung;
use JTL\Session\Frontend;
use JTL\Cart\CartItem;
use JTL\Plugin\Plugin;
use Plugin\s360_netseasy_shop5\lib\Utils;
use Plugin\s360_netseasy_shop5\lib\Config;
use Plugin\s360_netseasy_shop5\lib\Database;
use Plugin\s360_netseasy_shop5\lib\OrderItemExtended;
use Plugin\s360_netseasy_shop5\lib\Controller\OrderController;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\OrderItem;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Operation\RetrievePaymentResponse;
use JTL\Helpers\Request;

/**
 * Class AdminController
 * Controls all admin actions.
 */
class AdminController
{

    use Utils;

    private const PAGINATION_PER_PAGE = 25;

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


    private PluginInterface $plugin;

    private $request;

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
        $this->plugin = $this->config->getPlugin();
        
        $this->request['action'] = Request::postVar('action', 'loadPayment');
        $this->request['page'] = Request::postInt('page', 1);
        $this->request['search'] = Request::postVar('search', '');
        $this->request['paymentId'] = Request::postVar('paymentId', null);
        $this->request['chargeId'] = Request::postVar('chargeId', null);
        $this->request['refundId'] = Request::postVar('refundId', null);
        $this->request['items'] = Request::postVar('items', []);
         
    }
    /**
     * Handles the request based on its type.
     * - For AJAX requests, it calls the handleAjax() method.
     * - For non-AJAX requests, it calls the handleDisplay() method.
     *
     * @return void|string Depending on the request type, it either returns nothing (for AJAX requests) 
     *                     or a string (for non-AJAX requests) representing the HTML to be displayed.
     * 
     * @throws \Exception Throws an exception if an unknown action is requested in the handleAjax() method.
     *
     * @access public
     */
    public function handle()
    {
        if (Request::isAjaxRequest()) {
            $this->handleAjax();
            return;
        }

        return $this->handleDisplay();
    }
    

    private function handleAjax(): void
    {

        header('Content-Type: application/json');
        try {
            switch ($this->request['action']) {
                case 'loadPayments': 
                    echo json_encode($this->loadPayments($this->request['page']), JSON_THROW_ON_ERROR);
                    break;
                case 'searchPayments': 
                    echo json_encode($this->searchPayments($this->request['search']), JSON_THROW_ON_ERROR);
                    break;
                case 'getPayment': 
                    echo json_encode($this->getPayment($this->request['paymentId']), JSON_THROW_ON_ERROR);
                    break;
                case 'performCharge': 
                    echo json_encode($this->performCharge($this->request['paymentId'], $this->request['items']), JSON_THROW_ON_ERROR);
                    break;
                case 'performRefund': 
                    echo json_encode($this->performRefund($this->request['paymentId'], $this->request['chargeId'], $this->request['items']), JSON_THROW_ON_ERROR);
                    break;
                case 'performCancel': 
                    echo json_encode($this->performCancel($this->request['paymentId']), JSON_THROW_ON_ERROR);
                    break;
                case 'performCancelPendingRefund': 
                    echo json_encode($this->performCancelPendingRefund($this->request['refundId']), JSON_THROW_ON_ERROR);
                    break;
                default:
                    throw new \Exception('handleAjax: Unknown action requested ' . $this->request['action']);
            }
        } catch (\Exception $ex) {
            $this->debug($ex->getMessage());
            echo json_encode(['result' => 'error', 'message' => $ex->getMessage()]);
        }
        exit();
    }

    private function handleDisplay(): string
    {
        if (isset($this->request['page'])) {
            Shop::Smarty()->assign("page", $this->request['page']);
        } else {
            Shop::Smarty()->assign("page", 1);
        }
        Shop::Smarty()->assign('AdminmenuURL', $this->plugin->getPaths()->getAdminURL());
        if($this->config->isShopAtLeast52()) {
            Shop::Smarty()->assign('AdminPluginURL', $this->plugin->getPaths()->getBackendURL());
        } else {
            Shop::Smarty()->assign('AdminPluginURL', rtrim($this->plugin->getPaths()->getShopURL(), '/') . '/admin/plugin.php?kPlugin=' . $this->plugin->getID());
        }
        return Shop::Smarty()->fetch($this->plugin->getPaths()->getAdminPath() . "template/orders.tpl");
    }

    private function logReturnError($ex): array
    {
        $this->debug($ex->getMessage());
        return [
            'result' => 'error',
            'message' => $ex->getMessage()
        ];
    }

    private function loadPayments($page): array
    {
        try {
            $total = (int) $this->database->selectTotal();
            $limit = self::PAGINATION_PER_PAGE;
            $offset = max(0, ($page - 1) * $limit);

            Shop::Smarty()->assign("page", $this->request['page']);
            Shop::Smarty()->assign("maxpage", ceil($total / $limit));

            $pagedPayments = $this->database->selectPaymentsPaged($offset, $limit);
            foreach ($pagedPayments as $key => $payment) {
                $pagedPayments[$key] = $this->prepareListItem($payment);
            }
            Shop::Smarty()->assign('payments', $pagedPayments);

            return ['payments' => $pagedPayments,
                'result' => 'success',
                'total' => $total,
                'html' => Shop::Smarty()->fetch($this->plugin->getPaths()->getAdminPath() . 'template/orders_inc.tpl')
            ];
        } catch (\Exception $ex) {
            return $this->logReturnError($ex);
        }
    }

    private function searchPayments($search): array
    {
        try {
            $searchedPayments = $this->database->selectPaymentsSearched($search);
            foreach ($searchedPayments as $key => $payment) {
                $searchedPayments[$key] = $this->prepareListItem($payment);
            }
            Shop::Smarty()->assign('payments', $searchedPayments);

            return [
                'result' => 'success',
                'html' => Shop::Smarty()->fetch($this->plugin->getPaths()->getAdminPath() . 'template/orders_inc.tpl')
            ];
        } catch (\Exception $ex) {
            return $this->logReturnError($ex);
        }
    }

    private function getPayment($paymentId): array
    {
        try {
            /** @var RetrievePaymentResponse $retrievePaymentResponse */
            $retrievePaymentResponse = $this->orderController->retrievePayment($paymentId);
            // NOTE: neither ->error, nor ->message are fields defined on this response - this is an stdClass when an exception occured.
            if (isset($retrievePaymentResponse->error)) {
                throw new \Exception($retrievePaymentResponse->message ?? '');
            }
            Shop::Smarty()->assign('thePayment', $retrievePaymentResponse->getPayment());
            Shop::Smarty()->assign('paymentJson', $retrievePaymentResponse->getJson());
            Shop::Smarty()->assign('debugBackend', $this->config->debugBackend());

            $dbPayment = $this->database->selectOrderByPaymentId($paymentId);
            if(empty($dbPayment)) {
                throw new \Exception('No order found in plugin tables for payment id ' . $paymentId);
            }
            Shop::Smarty()->assign('dbPayment', $this->prepareListItem($dbPayment));
            //ThePayment enthält keine Orderitems
            $jtlOrder = new Bestellung((int) $dbPayment->kBestellung, true);
            
            $conversionFactor = $jtlOrder->Waehrung->getConversionFactor();
            if ($conversionFactor!==1) {
                Frontend::set("conversionFactor", $jtlOrder->Waehrung->getConversionFactor());
            }
            
            if ($jtlOrder->kBestellung === null) {
                return ['result' => 'success', 'html' => Shop::Smarty()->fetch($this->plugin->getPaths()->getAdminPath() . 'template/order.tpl')];
            }
            $jtlOrderItems = $this->makeJTLOrderItems($jtlOrder);

            $charges = $this->makeAssoc($retrievePaymentResponse->getPayment()->getCharges(), $jtlOrder->Positionen);
            $retrievePaymentResponse->getPayment()->setCharges($charges);

            $refunds = $this->makeAssoc($retrievePaymentResponse->getPayment()->getRefunds(), $jtlOrder->Positionen);
            $retrievePaymentResponse->getPayment()->setRefunds($refunds);

            foreach ($charges as $chargeId => $charge) {
                $jtlOrderItems = $this->decrementQtys($charge->getOrderItems(), $jtlOrderItems);

                $results = $this->database->selectRefunds($charge->getChargeId(), true);
                if ($results) {
                    $chargedItems = $charge->getOrderItems();
                    foreach ($results as $result) {
                        $refundId = $result->refundId;
                        $refund = $refunds[$refundId] ?? null;
                        if ($refund && $this->isInRefundState($refund->getState())) {
                            $chargedItems = $this->decrementQtys($refund->getOrderItems(), $chargedItems);
                        }
                    }
                    $charge->setOrderItems($chargedItems);
                    $charges[$chargeId] = $charge;
                }
            }
            $retrievePaymentResponse->getPayment()->setCharges($charges);

            Shop::Smarty()->assign('jtlOrderItems', $jtlOrderItems);
            Shop::Smarty()->assign('jtlOrderTotalAmount', $jtlOrder->fGesamtsumme * $conversionFactor);
            Shop::Smarty()->assign('thePayment', $retrievePaymentResponse->getPayment());

            return ['result' => 'success', 'html' => Shop::Smarty()->fetch($this->plugin->getPaths()->getAdminPath() . 'template/order.tpl')];
        } catch (\Exception $ex) {
            return $this->logReturnError($ex);
        }
    }

    private function isInRefundState($state): bool
    {
        return ($state === Config::PAYMENT_REFUND_STATUS_PENDING || $state === Config::PAYMENT_REFUND_STATUS_COMPLETED);
    }

    private function decrementQtys(array $rItems, array $lItems): array
    {
        foreach ($rItems as $wkpos => $rItem) {

            $rQty = $rItem->getQuantity();
            $lQty = $lItems[$wkpos]->getQuantity();
            $nQty = $lQty - $rQty;

            $lItems[$wkpos]->setQuantity($nQty);
        }
        return $lItems;
    }

    private function makeJTLOrderItems($jtlOrder): array
    {
        $cumulatedDelta = 0;
        $cumulatedDeltaNet = 0;
        $jtlOrderItems = [];
        foreach ($jtlOrder->Positionen as $pos) {
            $cartItem = new CartItem($pos->kWarenkorbPos);
            //keine OrderItems in RetrievePaymentResponse, müssen neu berechnet werden:
            $orderItem = $this->orderController->createNetsEasyOrderItem($cartItem, $cumulatedDelta, $cumulatedDeltaNet, true);
            $jtlOrderItems[$pos->kWarenkorbPos] = $orderItem;
        }
        if (!empty($jtlOrderItems) && $jtlOrder->fGuthaben < 0.0) {
            $orderItem = $this->orderController->createAccountBalanceItem((float) $jtlOrder->fGuthaben, true);
            $jtlOrderItems[0] = $orderItem;
        }

        return $jtlOrderItems;
    }
    /*
     * Fügt an den Response die chargeId, refundId und kWarenkobPos
     * als Schlüssel für Charges, Refunds und OrderItems
     */

    private function makeAssoc($transactions, $positions): array
    {
        $_transactions = [];
        foreach ($transactions as $transaction) {
            $itemsAssoc = [];
            foreach ($transaction->getOrderItems() as $item) {
                /** @var OrderItem $item */
                foreach ($positions as $pos) {
                    if ($this->isItem($pos, $item)) {
                        $itemExtended = new OrderItemExtended((array) $item->getBody());
                        $itemExtended->setOriginalQuantity($item->getQuantity());
                        $itemsAssoc[$pos->kWarenkorbPos] = $itemExtended;
                    }
                }
                if ($item->getReference() === "useCredit") {
                    $itemExtended = new OrderItemExtended((array) $item->getBody());
                    $itemExtended->setOriginalQuantity($item->getQuantity());
                    $itemsAssoc[0] = $itemExtended;
                }
            }
            $transaction->setOrderItems($itemsAssoc);
            $_transactions[$transaction->getId()] = $transaction;
        }
        return $_transactions;
    }

    private function isItem($pos, $chargedItem): bool
    {
        if (((int) $pos->kArtikel === 0 &&
            $pos->cName === $chargedItem->getReference()) ||
            ((int) $pos->kArtikel !== 0 &&
            $chargedItem->getReference() === $pos->cArtNr)) {
            return true;
        }
        return false;
    }

    private function performCharge($paymentId, $items): array
    {
        try {
            $payment = $this->database->selectOrderByPaymentId($paymentId);
            if(empty($payment)) {
                throw new \Exception('Order not found for paymentId ' . $paymentId);
            }
            $amount = (float) $payment->reservedAmount;

            $orderItems = [];
            if (!empty($items)) {
                $amount = 0;
                $orderItems = $this->recalculateOrderItems($amount, $items, (int) $payment->kBestellung);
            }
            $return = $this->orderController->chargePayment($paymentId, $amount, $orderItems);
            if (isset($return, $return->error)) {
                return ['result' => 'error', 'message' => $return->message];
            }
            return ['result' => 'success'];
        } catch (\Exception $ex) {
            return $this->logReturnError($ex);
        }
    }

    private function recalculateOrderItems(&$orderItemAmount, $items, $kBestellung): array
    {
        $orderItems = [];
        $cumulatedDelta = 0;
        $cumulatedDeltaNet = 0;

        foreach ($items as $item) {
            $wkpos = (int) $item['wkpos'];

            if ($wkpos > 0) {
                $cartItem = new CartItem($wkpos);
                $cartItem->nAnzahl = $item['qty'];
                $orderItem = $this->orderController->createNetsEasyOrderItem($cartItem, $cumulatedDelta, $cumulatedDeltaNet);
            } elseif ($wkpos === 0) {
                $jtlOrder = new Bestellung($kBestellung, true);
                $balance = (float) $jtlOrder->fGuthaben;
                if ($balance < 0.0) {
                    $orderItem = $this->orderController->createAccountBalanceItem($balance);
                }
            }

            // Check if $orderItem is set and not null
            if (isset($orderItem) && $orderItem !== null) {
                $orderItemAmount += $orderItem->getGrossTotalAmount();
                $orderItems[] = $orderItem;
            }
        }

        return $orderItems;
    }

    private function performRefund($paymentId, $chargeId, $items): array
    {
        try {
            $payment = $this->database->selectOrderByPaymentId($paymentId);
            $amount = (float) $payment->chargedAmount;
            $orderItems = [];
            if (!empty($items)) {
                $amount = 0;
                $orderItems = $this->recalculateOrderItems($amount, $items, (int) $payment->kBestellung);
            } else {
                $chargeId = $payment->chargeId;
            }

            $return = $this->orderController->refundPayment($paymentId, $chargeId, $amount, $orderItems);
            if (isset($return->error)) {
                return ['result' => 'error', 'message' => $return->message];
            }
            return ['result' => 'success'];
        } catch (\Exception $ex) {
            return $this->logReturnError($ex);
        }
    }

    private function performCancel($paymentId): array
    {
        try {
            $payment = $this->database->selectOrderByPaymentId($paymentId);
            $return = $this->orderController->cancelPayment($paymentId, (float) $payment->reservedAmount);
            if (isset($return->error)) {
                return ['result' => 'error', 'message' => $return->message];
            }
            return ['result' => 'success'];
        } catch (\Exception $ex) {
            return $this->logReturnError($ex);
        }
    }

    private function performCancelPendingRefund($refundId): array
    {
        try {
            $return = $this->orderController->cancelPendingRefund($refundId);
            if (isset($return->error)) {
                return ['result' => 'error', 'message' => $return->message];
            }
            return ['result' => 'success'];
        } catch (\Exception $ex) {
            return $this->logReturnError($ex);
        }
    }

    private function prepareListItem($payment): object
    {
        $payment->createdAt = $this->convertDate($payment->createdAt, true);
        $payment->updatedAt = $this->convertDate($payment->updatedAt, true);
        if (!empty($this->config->getApiKey())) {
            return $this->setActions($payment);
        }
        return $payment;
    }

    private function setActions($payment): object
    {
        $actions = (object) [];
        $actions->cancel = (object) [];
        $status = null;

        if ($payment->reservedAmount === $payment->chargedAmount) {
            $status = Config::PAYMENT_STATUS_CHARGED;
        }
        if ((float) $payment->reservedAmount > 0.0 && (float) $payment->chargedAmount === 0.0) {
            $status = Config::PAYMENT_STATUS_RESERVED;
        }
        if ($payment->reservedAmount > $payment->chargedAmount && $payment->chargedAmount > 0.0) {
            $status = Config::PAYMENT_STATUS_CHARGED_PARTIAL;
        }
        if ($payment->refundedAmount === $payment->chargedAmount && $payment->refundedAmount > 0.0) {
            $status = Config::PAYMENT_STATUS_REFUNDED;
        }
        if ($payment->refundedAmount < $payment->chargedAmount && $payment->refundedAmount > 0.0) {
            $status = Config::PAYMENT_STATUS_REFUNDED_PARTIAL;
        }
        if ($payment->status === Config::PAYMENT_STATUS_CANCELLED) {
            $status = Config::PAYMENT_STATUS_CANCELLED;
        }

        $payment->internalStatus = $status;

        if ($status === Config::PAYMENT_STATUS_RESERVED) {
            $actions->charge = true;
            $actions->partialcharge = true;
            $actions->cancel->payment = true;
            $payment->actions = $actions;
            return $payment;
        }
        if ($status === Config::PAYMENT_STATUS_CHARGED_PARTIAL) {
            $actions->partialcharge = true;
        }
        if ($status === Config::PAYMENT_STATUS_CHARGED && $payment->chargeId) {
            $actions->refund = true;
        }

        $payment->actions = $actions;

        return $payment;
    }
}
