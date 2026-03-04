<?php declare(strict_types=1);

namespace Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Operation;

use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Operation\Operation;

abstract class Request extends Operation
{

    protected $path = "";
    protected $params = [];
    protected $method = "";
    protected $idempotence = false;
    protected $body = "";

    public function getIdem(): bool
    {
        return $this->idempotence;
    }

    public function getPath(): string
    {
        return vsprintf($this->path, $this->params);
    }

    public function getMethod(): string
    {
        return $this->method;
    }

    abstract public function getShortName();
}
