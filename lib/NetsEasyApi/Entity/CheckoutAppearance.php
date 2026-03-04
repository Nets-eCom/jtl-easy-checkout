<?php declare(strict_types=1);

namespace Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity;

use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\DisplayOptions;
use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\TextOptions;

class CheckoutAppearance extends Element
{

    /**
     * displayOptions object optional
     * Controls what is displayed on the checkout page.
     */
    private $displayOptions;

    /**
     * textOptions object optional
     * Controls what text is displayed on the checkout page.
     */
    private $textOptions;

    public function __construct(array $data = null)
    {
        $this->displayOptions = new DisplayOptions();
        $this->textOptions = new TextOptions();

        if ($data) {
            $this->fill($data);
        }
    }

    public function fill(array $data): void
    {
        if (isset($data['displayOptions'])) {
            $this->displayOptions->fill((array) $data['displayOptions']);
        }
        if (isset($data['textOptions'])) {
            $this->textOptions->fill((array) $data['textOptions']);
        }
    }

    public function getBody(): ?array
    {
        $body = [];
        if (isset($this->displayOptions) && ($_ = $this->displayOptions->getBody()) !== null) {
            $body['displayOptions'] = $_;
        }
        if (isset($this->textOptions) && ($_ = $this->textOptions->getBody()) !== null) {
            $body['textOptions'] = $_;
        }

        return (!empty($body)) ? $body : null;
    }

    public function getDisplayOptions(): DisplayOptions
    {
        return $this->displayOptions;
    }

    public function getTextOptions(): TextOptions
    {
        return $this->textOptions;
    }

    public function setDisplayOptions(DisplayOptions $displayOptions): void
    {
        $this->displayOptions = $displayOptions;
    }

    public function setTextOptions(TextOptions $textOptions): void
    {
        $this->textOptions = $textOptions;
    }
}
