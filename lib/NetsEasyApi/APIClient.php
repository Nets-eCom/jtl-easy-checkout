<?php declare(strict_types=1);

namespace Plugin\s360_netseasy_shop5\lib\NetsEasyApi;

use JTL\Shop;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Exception\CurlException;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Exception\ApiException;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Exception\BusinessError;
use Plugin\s360_netseasy_shop5\lib\Config;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Operation\CreatePaymentResponse;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Operation\Request;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Operation\RetrievePaymentResponse;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Operation\ChargePaymentResponse;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Operation\RefundChargeResponse;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Operation\RetrieveChargeResponse;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Operation\RetrieveRefundResponse;

/*
 * API Client
 */

class APIClient
{

    private const API_URL = "https://api.dibspayment.eu/v1";
    private const API_SANDBOX_URL = "https://test.api.dibspayment.eu/v1";

    private $apiURL;
    private $apiKey;
    private $userAgent = "JTL Shop 5";

    private const CONTENT_TYPE = "application/*+json";

    private $contentLength = 0;
    private $requestType = null;
    private $responseCode = null;

    public function __construct($apiConfig = null)
    {
        if (!$apiConfig) {
            throw new \Exception("Missing NetsEasy API configuration!");
        }
        switch ($apiConfig->mode) {
            case "live": $this->apiURL = self::API_URL;
                break;
            case "sandbox": $this->apiURL = self::API_SANDBOX_URL;
                break;
        }
        $this->apiKey = $apiConfig->apiKey;
    }

    private function buildHeader($pluginVersion, bool $createKey = false): array
    {
        // Create a local variable with the dynamic commercePlatformTag data
        $commercePlatformTag = sprintf(
            '%s %s, %s, php%s',
            'JTL Shop',               // Static shop platform name
            \APPLICATION_VERSION,     // Shop platform version
            $pluginVersion,           // Plugin version
            phpversion()              // PHP version
        );

        $header = [
            "Host: " . parse_url($this->apiURL, PHP_URL_HOST),
            "Authorization: " . $this->apiKey,
            "CommercePlatformTag: " . $commercePlatformTag,
            "Cache-Control: no-cache",
            "Content-Type: " . self::CONTENT_TYPE,
            "Content-Length: " . $this->contentLength
        ];

        $idempotencyKey = $createKey ? md5(uniqid((string)mt_rand(), true)) : '';
        if ($idempotencyKey !== '') {
            $header[] = "Idempotency-Key: " . $idempotencyKey;
        }

        return $header;
    }

    /**
    * Handles the API request by sending it to the specified API URL and returns the response.
    * It also logs various information if debugBackend is enabled in the configuration.
    *
    * @param Request $request The request object containing all the necessary information for the API call.
    * @return mixed The response from the API call after being checked by the checkResponse method.
    * @throws \Exception Throws an exception if no request is provided, the body is empty, or there is an error encoding JSON.
    * @throws CurlException Throws a CurlException if there is an error during the cURL execution.
    *
    * @access public
    */
    public function handle($request)
    {
        if ($request === false) {
            throw new \Exception("No request in APIClient!");
        }
        /** @var Request $request */
        $this->requestType = $request->getShortName();
        $config = Config::getInstance();
        if ($config->debugBackend()) {
            Shop::Container()->getLogService()->debug("NETSEASY> Handle " . $this->requestType . " (Object) : " . print_r($request, true));
        }
        $body = $request->getJson();
        if ($body === null) {
            throw new \Exception("Body is empty, nothing to send!");
        }
        if ($body === false) {
            throw new \Exception("Error encoding JSON!");
        }
        $body = html_entity_decode($body);
        if ($config->debugBackend()) {
            Shop::Container()->getLogService()->debug("NETSEASY> Handle " . $this->requestType . " (JSON) : " . $body);
        }
        $this->contentLength = strlen($body);

        $curl = curl_init();

        $curl_options = [
            CURLOPT_URL => $this->apiURL . $request->getPath(),
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_SSL_VERIFYPEER => true, //false um die Überprüfung des Peerzertifikats seitens cURL zu unterdrücken
            CURLOPT_RETURNTRANSFER => true, //true um den Transfer als String zurückzuliefern, anstatt ihn direkt auszugeben.
            CURLOPT_ENCODING => "",
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => $request->getMethod(),
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => $this->buildHeader($config->getPluginVersion(),$request->getIdem())
        ];

        if ($config->debugBackend()) {
            Shop::Container()->getLogService()->debug("NETSEASY> Curl options: " . print_r($curl_options, true));
        }

        curl_setopt_array($curl, $curl_options);
        $json_response = curl_exec($curl);
        if ($json_response === false) {
            $errno = curl_errno($curl);
            throw new CurlException(curl_strerror($errno), $errno);
        }

        $this->responseCode = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        curl_close($curl);

        $jsonDecodedResponse = json_decode($json_response);
        if ($config->debugBackend()) {
            Shop::Container()->getLogService()->debug("NETSEASY> Handle raw " . $this->requestType . "> Response : " . print_r($jsonDecodedResponse, true));
        }

        $response = $this->checkResponse($jsonDecodedResponse);
        if ($config->debugBackend()) {
            Shop::Container()->getLogService()->debug("NETSEASY> Handle checked " . $this->requestType . " : " . print_r($response, true));
        }
        return $response;
    }

   /**
    * Checks the response and returns an appropriate object or value based on the response code.
    *
    * @param object $response The response object to be checked.
    * @return mixed An instance of a response class, a boolean value, or throws an exception.
    * @throws \Exception Throws an exception if the response class corresponding to the request type is not found.
    * @throws BusinessError Throws a business error if the response code indicates a bad request.
    * @throws ApiException Throws an API exception for various error response codes such as unauthorized, not found, etc.
    *
    * @access private
    */
    private function checkResponse($response)
    {
        switch ($this->responseCode) {
            case 200:
            case 201: //Success
                //get Response to corresponding Request
                $requestMapping = [
                    'CreatePaymentRequest' => CreatePaymentResponse::class,
                    'RetrievePaymentRequest' => RetrievePaymentResponse::class,
                    'ChargePaymentRequest' => ChargePaymentResponse::class,
                    'RefundChargeRequest' => RefundChargeResponse::class,
                    'RetrieveChargeRequest' => RetrieveChargeResponse::class,
                    'RetrieveRefundRequest' => RetrieveRefundResponse::class,
                ];
                if (!isset($requestMapping[$this->requestType])) {
                    throw new \Exception("Response class for " . $this->requestType . " not found!");
                }
                return new $requestMapping[$this->requestType]((array) $response);
            case 204:
                /*
                 * UpdateReferenceInformation
                 * CancelPendingRefund
                 * TerminatePayment
                 * CancelPayment
                 */
                return true;
            case 400: //Bad Request
                throw new BusinessError("Bad Request", $this->responseCode, $response->errors);
            case 401: //Unauthorized
                throw new ApiException("Unauthorized", $this->responseCode);
            case 404: //Not Found
                throw new ApiException("Not Found", $this->responseCode);
            case 405: //Method Not Allowed
                throw new ApiException("Method Not Allowed", $this->responseCode);
            case 402: //Client Error
            case 500: //Internal Server Error
                throw new ApiException($response->message . " (" . $response->source . ")", $this->responseCode);
        }
    }
}
