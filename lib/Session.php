<?php declare(strict_types=1);

namespace Plugin\s360_netseasy_shop5\lib;

use JTL\Session\Frontend;
use Plugin\s360_netseasy_shop5\lib\Config;

class Session
{

    private const KEY_SESSION_DATA = "session";
    private const KEY_DISABLED = "disabled";

    private static $instance;
    private $session;

    public static function getInstance(): Session
    {
        if (self::$instance === null) {
            if (!isset($_SESSION[Config::PLUGIN_ID])) {
                $_SESSION[Config::PLUGIN_ID] = new \stdClass();
            }
            self::$instance = new self();
        }
        return self::$instance;
    }

    protected function __construct()
    {
        $this->session = &$_SESSION[Config::PLUGIN_ID];
        if (is_object($this->session)) {
            $this->session = (array) $this->session;
        }
    }

    //activate functions
    public function disablePaymentPlugin()
    {
        // Plugin disabled in case ApiRequest fails!
        $this->session['mode'] = self::KEY_DISABLED;
    }

    public function isDisabled(): bool
    {
        // Plugin disabled in case ApiRequest fails!
        return isset($this->session['mode']) && $this->session['mode'] === self::KEY_DISABLED;
    }

    //sessionData functions
    public function setData($key, $value): void
    {
        if (!empty($key)) {
            $this->session[self::KEY_SESSION_DATA][$key] = $value;
        }
    }
    
    /**
     * Retrieves data from the session based on a specific key.
     *
     * @param string $key The key used to retrieve the corresponding session data.
     *
     * @return mixed The data associated with the given key if it exists and is not empty; otherwise, false.
    */    
    
    public function getData($key)
    {
        if (isset($this->session[self::KEY_SESSION_DATA][$key]) && !empty($this->session[self::KEY_SESSION_DATA][$key])) {
            return $this->session[self::KEY_SESSION_DATA][$key];
        }

        return false;
    }

    public function unsetData(): void
    {
        $this->session[self::KEY_SESSION_DATA] = null;
    }

    // used in paymethod constuctor
    public function getCurrency(): ?string 
    {
        return Frontend::getCurrency()->getCode();
    }

    public function getCountry(): ?string
    {
        if(isset(Frontend::getCustomer()->cLand) && !empty(Frontend::getCustomer()->cLand)) {
            return Frontend::getCustomer()->cLand;
        }
        return null;
    }

    public function isUsingAccountBalance(): bool
    {
        return (isset($_SESSION['Bestellung']->GuthabenNutzen) && (int) $_SESSION['Bestellung']->GuthabenNutzen === 1);
    }

    public function getAccountBalance(): float
    {
        return $this->isUsingAccountBalance() ? $_SESSION['Bestellung']->GuthabenGenutzt : 0.0;
    }
}
