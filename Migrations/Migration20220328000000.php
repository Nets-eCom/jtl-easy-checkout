<?php

namespace Plugin\s360_netseasy_shop5\Migrations;

use JTL\Plugin\Migration;
use JTL\Update\IMigration;
use Plugin\s360_netseasy_shop5\lib\Config;

class Migration20220328000000 extends Migration implements IMigration
{

    public function up()
    {
        $stmt = "CREATE TABLE IF NOT EXISTS  `" . Config::TABLE_NAME_ORDER . "` (
                `paymentId` varchar(255) NOT NULL COMMENT 'NetsEasy Payment ID',
                `kBestellung` int(10) NOT NULL COMMENT 'kBestellung im JTL-Shop',
                `cBestellNr` varchar(255) NOT NULL COMMENT 'cBestellNr im JTL-Shop',
                `total` double(10,2) NOT NULL COMMENT 'Gesamtbetrag bei NetsEasy',
                `reservedAmount` double(10,2) NOT NULL COMMENT 'Autorisierter Betrag bei NetsEasy',
                `chargedAmount` double(10,2) NOT NULL COMMENT 'Eingezogener Betrag bei NetsEasy',
                `chargeId` varchar(255) NOT NULL COMMENT 'NetsEasy Charge ID',
                `refundedAmount` double(10,2) NOT NULL COMMENT 'Erstatteter Betrag bei NetsEasy',
                `refundId` varchar(255) NOT NULL COMMENT 'NetsEasy Refund ID',
                `currency` varchar(255) NOT NULL COMMENT 'iso3 Währung bei NetsEasy',
                `createdAt` timestamp NULL DEFAULT NULL COMMENT 'UNIX-Timestamp der Erstellung des Eintrags',
                `updatedAt` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'UNIX-Timestamp der letzten Aktualisierung',
                `status` enum('reserved','cancelled','charged','refunded','refund initiated','pending','charge failed','refund failed','cancel failed') NOT NULL COMMENT 'Vom Plugin gesetzter Status',
                PRIMARY KEY (`kBestellung`)
            ) ENGINE=InnoDB CHARSET=utf8 COLLATE utf8_unicode_ci COMMENT = 'Tabelle enthält die Transaktionen zu den Bestellungen im JTL-Shop'";
        $this->execute($stmt);

        $stmt = "CREATE TABLE IF NOT EXISTS  `" . Config::TABLE_NAME_NOTIFICATION . "` (
                `id` varchar(255) NOT NULL COMMENT 'Id des Events',
                `paymentId` varchar(255) NOT NULL COMMENT 'NetsEasy corresponding Payment ID',
                `timestamp` datetime NOT NULL COMMENT 'Timestamp der Notification aus dem Payload',
                `event` enum('payment.checkout.completed') NOT NULL COMMENT 'Event aus dem Payload',
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB CHARSET=utf8 COLLATE utf8_unicode_ci COMMENT = 'Tabelle wird bereinigt um alle Notifications älter 30 Tage'";
        $this->execute($stmt);

        $stmt = "CREATE TABLE IF NOT EXISTS  `" . Config::TABLE_NAME_CHARGES . "` (
                `chargeId` varchar(255) NOT NULL COMMENT 'NetsEasy Charge ID',
                `refundId` varchar(255) NOT NULL COMMENT 'NetsEasy corresponding Refund ID'
            ) ENGINE=InnoDB CHARSET=utf8 COLLATE utf8_unicode_ci COMMENT = 'Zuordnung Charges und Refunds'";
        $this->execute($stmt);
    }

    public function down()
    {
        if ($this->doDeleteData()) {
            $this->execute("DROP TABLE IF EXISTS `" . Config::TABLE_NAME_ORDER . "`");
            $this->execute("DROP TABLE IF EXISTS `" . Config::TABLE_NAME_NOTIFICATION . "`");
            $this->execute("DROP TABLE IF EXISTS `" . Config::TABLE_NAME_CHARGES . "`");
        }
    }
}
