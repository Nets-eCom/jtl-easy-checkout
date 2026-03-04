<?php

use JTL\Router\Route;
use JTL\Shop;
use Plugin\s360_netseasy_shop5\lib\Config;
use Plugin\s360_netseasy_shop5\lib\Database;

/** @var Config $config */
$config = Config::getInstance();
/** @var Database $database */
$database = Database::getInstance();

Shop::Smarty()->assign("duringOrder", $config->getPaymethod()->getDuringOrder());
Shop::Smarty()->assign("apiConfig", $config->getApiConfig());
Shop::Smarty()->assign("checkoutKey", $config->getCheckoutKey());
Shop::Smarty()->assign("webhookLink", $database->getLinkWebhookUrl());
Shop::Smarty()->assign("notificationLink", $database->getLinkNotificationUrl());
Shop::Smarty()->assign("returnLink", $database->getLinkReturnUrl());
Shop::Smarty()->assign("cancelLink", $database->getLinkCancelUrl());

$zahlungsart = $config->getPaymethod();
$stmt = "SELECT tva.cName,tva.cLaender, tza.cName as zaName FROM tversandartzahlungsart as tvz, tversandart as tva, tzahlungsart as tza WHERE tvz.kVersandart=tva.kVersandart and tvz.kZahlungsart=tza.kZahlungsart AND tvz.kZahlungsart IN (SELECT kZahlungsart FROM `tzahlungsart` where cModulId like '%netseasy%')";
$versandarten = Shop::Container()->getDB()->executeQueryPrepared($stmt, [], 2);

if (!empty($versandarten)) {
    Shop::Smarty()->assign("versandarten", $versandarten);
}

if ($config->isShopAtLeast52()) {
    Shop::Smarty()->assign("paymentMethodsUrl", Shop::getURL() ."/" . \PFAD_ADMIN . Route::PAYMENT_METHODS);
    Shop::Smarty()->assign("shippingMethodsUrl", Shop::getURL() ."/" . \PFAD_ADMIN . Route::SHIPPING_METHODS);
} else {
    Shop::Smarty()->assign("paymentMethodsUrl", Shop::getURL() ."/" . \PFAD_ADMIN . "zahlungsarten.php");
    Shop::Smarty()->assign("shippingMethodsUrl", Shop::getURL() ."/" . \PFAD_ADMIN ."versandarten.php");
}

Shop::Smarty()->display($config->getPlugin()->getPaths()->getAdminPath() . "template/help.tpl");
