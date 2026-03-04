<?php
declare(strict_types=1);
namespace Plugin\s360_netseasy_shop5\lib;

use JTL\Shop;
use JTL\Session\Frontend;
use JTL\Checkout\Bestellung;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Operation\CreatePaymentResponse;
use Plugin\s360_netseasy_shop5\lib\Utils;
use Plugin\s360_netseasy_shop5\lib\Config;
use Plugin\s360_netseasy_shop5\lib\Database;
use Plugin\s360_netseasy_shop5\lib\Session;
use Plugin\s360_netseasy_shop5\lib\Controller\OrderController;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\APIClient;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Exception\BusinessError;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Exception\ApiException;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Exception\CurlException;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Operation\CreatePaymentRequest;
use JTL\Services\JTL\LinkService;
use JTL\Helpers\Request;
use JTL\Helpers\Text;

/** benötigt für fakeBestellung() */
require_once PFAD_ROOT . PFAD_INCLUDES . 'bestellabschluss_inc.php';

/**
 * Description of EmbeddedCheckout
 *
 * @author stantsch
 */
class EmbeddedCheckout
{

    use Utils;

    /** @var Session $session */
    private Session $session;

    /** @var Config $config */
    private Config $config;

    /** @var Database $database */
    private Database $database;

    /** @var OrderController $orderController */
    private OrderController $orderController;

    public function __construct()
    {
        $this->session = Session::getInstance();
        $this->config = Config::getInstance();
        $this->database = Database::getInstance();
        $this->orderController = OrderController::getInstance();
    }

    public function init(): void
    {
        if (Request::isAjaxRequest()) {
            $this->debug('Handling AJAX for embeddedPayment');
            if ($this->config->isShopAtLeast52()) {
                $orderHandler = new \JTL\Checkout\OrderHandler(
                    Shop::Container()->getDB(),
                    Frontend::getCustomer(),
                    Frontend::getCart()
                );
                /*
                 * Fix Warning: Undefined array key "kommentar" in /var/www/html/includes/src/Checkout/OrderHandler.php on line 481 
                 * JTL\Checkout\OrderHandler->fakeOrder(  )
                 */
                if (!isset($_SESSION['kommentar'])) {
                    $_SESSION['kommentar'] = "";
                }
                /**/
                $jtlOrder = $orderHandler->fakeOrder();
            } else {
                /** @noinspection PhpDeprecationInspection */
                $jtlOrder = fakeBestellung();
            }
            $this->prepareEmbeddedPayment($jtlOrder);
        } else {
            $this->debug('Handling embedded redirect.');
            $this->handleEmbeddedRedirect();
        }
    }
    
    public function embedded(): void
    {
         $this->init();
    }
    
    private function prepareEmbeddedPayment(Bestellung $jtlorder): void
    {
        $this->debug("Start prepareEmbeddedPayment", __FUNCTION__);
        $this->orderController->checkForCurrencyChanges();
        $this->orderController->checkForBasketChanges();

        $obj = (object) [];

        try {
            $client = new APIClient($this->config->getApiConfig());
            $paymentService = $this->orderController->getPaymentService();
            /**  @var CreatePaymentRequest $createPaymentRequest */
            $createPaymentRequest = $paymentService->createPayment($jtlorder);
            $this->debug('Start with prepareEmbeddedPayment CreatePaymentRequest');
            
            /** @var CreatePaymentResponse $createPaymentResponse */
            $createPaymentResponse = $client->handle($createPaymentRequest);
            $this->debug('Finish with prepareEmbeddedPayment CreatePaymentResponse');

            $this->session->setData("paymentId", $createPaymentResponse->getPaymentId());
            $this->session->setData("checkoutUrl", $this->database->getCheckoutUrl());
            $this->session->setData("orderAmount", $createPaymentRequest->getOrder()->getAmount());

            $obj->paymentId = $createPaymentResponse->getPaymentId();
        } catch (BusinessError $ex) {
            $this->debug("BusinessError: " . $ex->getMessage() . " Errors: " . print_r($ex->getErrors(), true), __FUNCTION__);
            $obj->errors = json_encode($ex->getErrors());
            $this->session->unsetData();
            $obj->error = true;
        } catch (ApiException $ex) {
            $this->debug("ApiException: " . $ex->getMessage(), __FUNCTION__);
            $this->session->unsetData();
            $obj->error = true;
        } catch (CurlException $ex) {
            $this->debug("CurlException: " . $ex->getMessage(), __FUNCTION__);
            $this->session->unsetData();
            $obj->error = true;
        } catch (\Exception $ex) {
            $this->debug("Exception: " . print_r($ex, true), __FUNCTION__);
            $this->session->unsetData();
            $obj->error = true;
        }
        $this->debug('JSON data object ' . print_r($obj, true));

        header('Content-Type: application/json');
        echo json_encode($obj);
        exit();
    }

    private function handleEmbeddedRedirect(): void
    {
        $isCancel = (bool) Text::filterXSS(Request::getVar("paymentFailed", false));
        if ($isCancel) {
            $this->debug('Embedded Redirect: paymentFailed.');
            header('Location: ' . LinkService::getInstance()->getStaticRoute('bestellvorgang.php'));
            exit;
        }

        $this->debug('Embedded Redirect, handing over to FrontendController::return');
        (new Controller\FrontendController())->return();
    }
}
