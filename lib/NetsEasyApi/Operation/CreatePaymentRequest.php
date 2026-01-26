<?php declare(strict_types=1);

namespace Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Operation;

use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Operation\Request;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\Order;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\CheckoutDetails;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\Notification;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\PaymentMethodDetails;

class CreatePaymentRequest extends Request
{

    protected $path = "/payments";
    protected $method = "POST";

    /*
     * order object required
     * Specifies an order associated with a payment. An order must contain at
     * least one order item. The amount of the order must match the sum of the
     * specified order items.
     */
    private $order;

    /*
     * checkout object required
     * Defines the behavior and style of the checkout page.
     */
    private $checkout;

    /*
     * merchantNumber string optional
     * The merchant number. Use this header only if you are a Nets partner and
     * initiating the checkout with your partner keys. If you are using the
     * integration keys for your webshop, there is no need to specify this
     * header.
     */
    private $merchantNumber = "";

    /*
     * notifications object optional
     * Notifications allow you to subscribe to status updates for a payment.
     */
    private $notifications;

    /*
     * array of paymentmethod objects optional
     */
    private $paymentMethods;
    
    /*
     * array of paymentmethodconfiguration objects optional
     */
    
    private $paymentMethodsConfiguration;
    
    public function __construct(array $data = [])
    {
        $this->order = new Order();
        $this->checkout = new CheckoutDetails();
        $this->notifications = new Notification();
        $this->paymentMethods = [];
        $this->paymentMethodsConfiguration = [];
        
        $this->fill($data);
    }

    public function fill(array $data): void
    {
        if (isset($data['order'])) {
            $this->order->fill((array) $data['order']);
        }
        if (isset($data['checkout'])) {
            $this->checkout->fill((array) $data['checkout']);
        }

        $this->merchantNumber = !empty($data['merchantNumber']) ? $data['merchantNumber'] : "";

        if (isset($data['notifications'])) {
            $this->notifications->fill((array) $data['notifications']);
        }
        if (!empty($data['paymentMethods'])) {
            foreach ($data['paymentMethods'] as $element) {
                $this->paymentMethods[] = new PaymentMethodDetails((array) $element);
            }
        } else {
            $this->paymentMethods = [];
        }
    }

    public function getBody(): ?array
    {
        $body = [];
        if (isset($this->order) && ($_ = $this->order->getBody()) !== null) {
            $body['order'] = $_;
        }
        if (isset($this->checkout) && ($_ = $this->checkout->getBody()) !== null) {
            $body['checkout'] = $_;
        }
        if (!empty($this->merchantNumber)) {
            $body['merchantNumber'] = $this->merchantNumber;
        }
        if (isset($this->notifications) && ($_ = $this->notifications->getBody()) !== null) {
            $body['notifications'] = $_;
        }
        foreach ($this->paymentMethods as $element) {
            if (($_ = $element->getBody()) !== null) {
                $body['paymentMethods'][] = $_;
            }
        }
        foreach ($this->paymentMethodsConfiguration as $element) {
                $body['paymentMethodsConfiguration'][] = $element;
        }
        return (!empty($body)) ? $body : null;
    }

    public function getOrder(): Order
    {
        return $this->order;
    }

    public function getCheckout(): CheckoutDetails
    {
        return $this->checkout;
    }

    public function getMerchantNumber(): string
    {
        return $this->merchantNumber;
    }

    public function getNotification(): Notification
    {
        return $this->notifications;
    }

    public function getPaymentMethods(): array
    {
        return $this->paymentMethods;
    }

    public function setOrder(Order $order): void
    {
        $this->order = $order;
    }

    public function setCheckout(CheckoutDetails $checkout): void
    {
        $this->checkout = $checkout;
    }

    public function setMerchantNumber(string $merchantNumber): void
    {
        $this->merchantNumber = $merchantNumber;
    }

    public function setNotification(Notification $notifications): void
    {
        $this->notifications = $notifications;
    }

    public function setPaymentMethods(array $paymentMethods): void
    {
        $this->paymentMethods = $paymentMethods;
    }
    
    public function setPaymentMethodsConfiguration(array $paymentMethodsConfiguration): void
    {
        $this->paymentMethodsConfiguration = [$paymentMethodsConfiguration];
    }
    
    public function addPaymentMethod(PaymentMethodDetails $paymentMethod): void
    {
        $this->paymentMethods[] = $paymentMethod;
    }

    public function getShortName()
    {
        return "CreatePaymentRequest";
    }
}
