<?php declare(strict_types=1);

namespace Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Exception;

class BusinessError extends ApiException
{

    protected $errors;

    public function __construct($message, $code, $errors)
    {
        $this->errors = (array) $errors;
        parent::__construct($message, $code);
    }

    public function getErrors()
    {
        return $this->errors;
    }
}
