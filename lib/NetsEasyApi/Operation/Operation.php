<?php declare(strict_types=1);

namespace Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Operation;

use Plugin\s360_netseasy_shop5\lib\NetsEasyApi\Entity\Element;

abstract class Operation extends Element
{

    public function getJson()
    {
        $body = $this->getBody();
        // The body might be an empty array for some requests - in that case we need to send an empty OBJECT
        if ($body !== null) {
            return json_encode(!empty($body) ? $body : new \stdClass());
        }

        return null;
    }
}
