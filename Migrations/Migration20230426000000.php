<?php

namespace Plugin\s360_netseasy_shop5\Migrations;

use JTL\DB\ReturnType;
use JTL\Plugin\Migration;
use JTL\Update\IMigration;
use Plugin\s360_netseasy_shop5\lib\Config;

class Migration20230426000000 extends Migration implements IMigration
{

    public function up()
    {
        $stmt = "ALTER TABLE `" . Config::TABLE_NAME_NOTIFICATION . "` MODIFY `event` varchar(255) NOT NULL COMMENT 'Event-Typ aus dem Payload von Webhooks'";
        $this->execute($stmt);

        $test = $this->getDB()->executeQuery('SHOW COLUMNS FROM '. Config::TABLE_NAME_NOTIFICATION .' LIKE \'rawData\'', ReturnType::AFFECTED_ROWS);
        if(empty($test)) {
            $stmt = "ALTER TABLE `" . Config::TABLE_NAME_NOTIFICATION . "` ADD COLUMN `rawData` MEDIUMTEXT NULL COMMENT 'Rohdaten des empfangenen Webhooks.'";
            $this->execute($stmt);
        }
    }

    public function down()
    {
        // The changes we made do not change the behavior for older plugin versions. No need to down migrate.
    }
}
