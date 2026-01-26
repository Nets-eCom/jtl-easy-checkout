<?php

use JTL\Shop;

$languages = Shop::Lang()->getAllLanguages();

$options = [];

foreach ($languages as $key => $language) {
    $option = new stdClass();
    $option->cWert = $language->getId();
    $option->cName = $language->getNameDE();
    $option->nSort = $key;
    $options[] = $option;
}

return $options;
