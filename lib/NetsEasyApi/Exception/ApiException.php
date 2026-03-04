<?php declare(strict_types=1);

namespace Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Exception;

class ApiException extends \Exception
{

    public function __construct($message, $code)
    {
        parent::__construct($message, (int) $code);
    }

    public function __toString()
    {
        return __CLASS__ . " Error [" . $this->code . "]: {$this->message}";
    }
}
