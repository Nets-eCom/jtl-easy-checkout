<?php declare(strict_types=1);

namespace Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity;

class TextOptions extends Element
{
    /*
     * completePaymentButtonText string optional
     * Overrides payment button text. The following predefined values are
     * allowed: pay, purchase, order, book, reserve, signup, subscribe, accept.
     * The payment button text is localized.
     */

    private $completePaymentButtonText = "";

    public function __construct(array $data = null)
    {
        if ($data) {
            $this->fill($data);
        }
    }

    public function fill(array $data): void
    {
        $this->completePaymentButtonText = $data['completePaymentButtonText'] ?? "";
    }

    public function getBody(): ?array
    {
        if (!empty($this->completePaymentButtonText)) {
            $body['completePaymentButtonText'] = $this->completePaymentButtonText;
        }
        return (!empty($body)) ? $body : null;
    }

    public function getCompletePaymentButtonText(): string
    {
        return $this->completePaymentButtonText;
    }

    public function setCompletePaymentButtonText(string $completePaymentButtonText): void
    {
        $this->completePaymentButtonText = $completePaymentButtonText;
    }
}
