<?php
declare(strict_types=1);
namespace Plugin\s360_netseasy_shop5\paymentmethod;

use JTL\Shop;
use JTL\Alert\Alert;
use JTL\Plugin\Payment\Method;
use JTL\Checkout\Bestellung;
use Plugin\s360_netseasy_shop5\lib\Utils;
use Plugin\s360_netseasy_shop5\lib\Config;
use Plugin\s360_netseasy_shop5\lib\Database;
use Plugin\s360_netseasy_shop5\lib\Session;
use Plugin\s360_netseasy_shop5\lib\Controller\OrderController;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\APIClient;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Exception\ApiException;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Exception\BusinessError;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Exception\CurlException;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Operation\CreatePaymentRequest;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Operation\CreatePaymentResponse;

class NetsEasy extends Method
{

    use Utils;

    /** @var Config $config */
    private $config;

    /** @var Database $database */
    private $database;

    /** @var Session $session */
    private $session;

    /** @var ?string $currencyCode */
    protected $currencyCode;

    /** @var ?string $countryCode */
    protected $countryCode;

    /** @var OrderController $orderController */
    protected $orderController;

    public const INTERNAL_NAME = "NetsEasy";
    public const SUPPORTED_COUNTRIES = ['ALL'];
    public const SUPPORTED_CURRENCIES = ['ALL'];

    public function init($nAgainCheckout = 0)
    {
        parent::init($nAgainCheckout);
        $this->name = 'Nets Easy';

        $this->config = Config::getInstance();
        $this->database = Database::getInstance();
        $this->session = Session::getInstance();
        $this->orderController = OrderController::getInstance();
        $this->currencyCode = $this->session->getCurrency();
        $this->countryCode = $this->session->getCountry();

        return $this;
    }

    //1st called method
    public function isValidIntern(array $args_arr = []): bool
    {
        if (!$this->duringCheckout) {
            $this->debug("Postorder payment is not supported, please enable preorder in payment method.", __FUNCTION__);
            return false;
        }
        return true;
    }

    //last called method
    public function isSelectable(): bool
    {
        if (!$this->config->isSupportedCurrency($this->currencyCode) || !$this->config->isActive()) {
            return false;
        }
        return true;
    }

    public function preparePaymentProcess(Bestellung $jtlorder): void
    {
        $this->debug("Start preparePaymentProcess", __FUNCTION__);
        $this->orderController->checkForCurrencyChanges();
        $this->orderController->checkForBasketChanges();

        try {
            $client = new APIClient($this->config->getApiConfig());
            $paymentService = $this->orderController->getPaymentService();

            /** @var CreatePaymentRequest $createPaymentRequest */
            $createPaymentRequest = $paymentService->createPayment($jtlorder);
            $this->debug('Start with preparePaymentProcess CreatePaymentRequest');

            /** @var CreatePaymentResponse $createPaymentResponse */
            $createPaymentResponse = $client->handle($createPaymentRequest);
            $this->debug('Finish with preparePaymentProcess CreatePaymentResponse');

            $this->session->setData("paymentId", $createPaymentResponse->getPaymentId());
            $this->session->setData("checkoutUrl", $createPaymentResponse->getHostedPaymentPageUrl());
            $this->session->setData("orderAmount", $createPaymentRequest->getOrder()->getAmount());

            $url = $createPaymentResponse->getHostedPaymentPageUrl();
            $language = $this->config->getSupportedLanguage();
            if ($language) {
                $url.="&language=".$language;
            }
            header('Location: ' . $url);
            exit;
        } catch (BusinessError $ex) {
            $this->debug("BusinessError: " . $ex->getMessage() . " Errors: " . print_r($ex->getErrors(), true), __FUNCTION__);
            foreach ($ex->getErrors() as $key => $errors) {
                foreach ($errors as $_key => $error) {
                    $error = str_replace("'", "", $error);
                    Shop::Container()->getAlertService()->addAlert(Alert::TYPE_ERROR, $error, $key . "." . $_key . "-" . str_replace(' ', '.', $error), ['saveInSession' => true]);
                }
            }
            $this->redirectOnError();
        } catch (ApiException $ex) {
            $this->debug("ApiException: " . $ex->getMessage(), __FUNCTION__);
            Shop::Container()->getAlertService()->addAlert(Alert::TYPE_ERROR, $this->config->translate('frontend_payment_apiexception'), "frontend_payment_apiexception", ['saveInSession' => true]);
            $this->redirectOnError();
        } catch (CurlException $ex) {
            $this->debug("CurlException: " . $ex->getMessage(), __FUNCTION__);
            Shop::Container()->getAlertService()->addAlert(Alert::TYPE_ERROR, $this->config->translate('frontend_payment_internalerror'), "frontend_payment_internalerror", ['saveInSession' => true]);
            $this->redirectOnError();
        } catch (\Exception $ex) {
            $this->debug("Exception: " . print_r($ex, true), __FUNCTION__);
            Shop::Container()->getAlertService()->addAlert(Alert::TYPE_ERROR, $this->config->translate('frontend_payment_internalerror'), "frontend_payment_internalerror", ['saveInSession' => true]);
            $this->redirectOnError();
        }
    }

    public function cancelOrder($kBestellung, $bDelete = false)
    {
        $this->debug("Cancelling kBestellung " . $kBestellung, __FUNCTION__);
        $dbPayment = $this->database->selectOrder($kBestellung);

        if (!empty($dbPayment)) {
            if ($dbPayment->status === Config::PAYMENT_STATUS_RESERVED) {
                $this->orderController->cancelPayment($dbPayment->paymentId, (float) $dbPayment->reservedAmount);
            } else {
                $this->debug("Skipping kBestellung:" . $kBestellung . " Payment is not in '" . Config::PAYMENT_STATUS_RESERVED . "' state.", __FUNCTION__);
            }
        } else {
            $this->debug("Order not found for kBestellung " . $kBestellung, __FUNCTION__);
        }

        return parent::cancelOrder($kBestellung, $bDelete);
    }

    public function isSupportedCurrency($supportedCurrencies): bool
    {
        $supported = in_array('ALL', $supportedCurrencies) || in_array($this->currencyCode, $supportedCurrencies);

        if (!$supported) {
            $this->debug("Selected currency is not supported. " . "(" . $this->currencyCode . ")", __FUNCTION__);
        }

        return $supported;
    }

    public function isSupportedCountry($supportedCountries): bool
    {
        $supported = in_array('ALL', $supportedCountries) || in_array($this->countryCode, $supportedCountries);

        if (!$supported) {
            $this->debug("Selected country is not supported. " . "(" . $this->countryCode . ")", __FUNCTION__);
        }

        return $supported;
    }

}
