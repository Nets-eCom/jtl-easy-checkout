<?php declare(strict_types=1);

namespace Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity;

abstract class Element
{

    abstract public function fill(array $data): void;

    abstract public function getBody(): ?array;

    protected function setFloatAmount($value): int
    {
        return (int) (floor($value * 100 + 0.5));
    }
}
