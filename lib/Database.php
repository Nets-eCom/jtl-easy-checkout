<?php
declare(strict_types=1);

namespace Plugin\s360_netseasy_shop5\lib;

use JTL\DB\ReturnType;
use JTL\Shop;
use JTL\DB\DbInterface;
use Plugin\s360_netseasy_shop5\lib\Utils;
use Plugin\s360_netseasy_shop5\lib\Config;

class Database
{

    use Utils;

    private static $instance;

    public static function getInstance(): Database
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * 
     * @var DbInterface
     */
    private DbInterface $db;

    protected function __construct()
    {
        $this->db = Shop::Container()->getDB();
    }

    public function prepareInsertOrder($obj, $action = false): object
    {
        $obj->createdAt = "CURRENT_TIMESTAMP";
        if ($action) {
            $this->insertObject(Config::TABLE_NAME_ORDER, $obj);
        }
        return $obj;
    }

    public function prepareInsertNotification($notification, $action = false): object
    {
        $obj = new \stdClass();
        $obj->id = $notification->id;
        $obj->paymentId = $notification->data->paymentId;
        $obj->timestamp = $notification->timestamp;
        $obj->event = $notification->event;
        try {
            $obj->rawData = json_encode($notification, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            // Failed to encode the raw data - this should not happen, but is not actually a problem because we are mostly interested in the the type of the event, not so much in its data.
        }
        if ($action) {
            $this->insertObject(Config::TABLE_NAME_NOTIFICATION, $obj);
        }
        return $obj;
    }

    public function insertObject($table, $obj): int
    {
        $this->debug("Start insert object " . print_r($obj, true) . " in '" . $table);
        return $this->db->insert($table, $obj);
    }

    public function prepareUpdateOrder($paymentId, $obj, $action = false): object
    {
        $obj->paymentId = $paymentId;
        if ($action) {
            $this->updateObject(Config::TABLE_NAME_ORDER, $obj);
        }
        return $obj;
    }

    public function updateObject($table, $obj): int
    {
        $this->debug("Start update object " . print_r($obj, true) . " in '" . $table);
        return $this->db->update($table, 'paymentId', $obj->paymentId, $obj);
    }
    
    /**
    * Selects an order by its payment ID from the database.
    *
    * @param int $paymentId The payment ID used to select the order.
    * @return mixed The selected order associated with the provided payment ID, or a boolean false if no order is found.
    * 
    * @access public
    */
    
    public function selectOrderByPaymentId($paymentId)
    {
        return $this->db->select(Config::TABLE_NAME_ORDER, 'paymentId', $paymentId);
    }

    public function selectNotification($paymentId, $event): array
    {
        $stmt = "SELECT * FROM " . Config::TABLE_NAME_NOTIFICATION . " WHERE paymentId = :paymentId AND event = :event ORDER BY timestamp DESC";
        $result = $this->db->executeQueryPrepared($stmt, ['paymentId' => $paymentId, 'event' => $event], ReturnType::SINGLE_ASSOC_ARRAY);
        return (empty($result)) ? [] : $result;
    }

    /**
    * Prepares and optionally inserts a refund object into a specified table.
    *
    * @param mixed $refundId The ID associated with the refund.
    * @param mixed $chargeId The ID associated with the charge.
    * @param bool $action Optional parameter that determines whether to insert the object into the table.
    * @return mixed Returns an object, or if action is true, the result of inserting the object into a table.
    * 
    * @access public
    */
    
    public function prepareInsertRefund($refundId, $chargeId, $action = false)
    {
        $obj = (object) [];
        $obj->chargeId = $chargeId;
        $obj->refundId = $refundId;
        return ($action) ? $this->insertObject(Config::TABLE_NAME_CHARGES, $obj) : $obj;
    }
    
    /**
     * Prepares and optionally inserts a charge object into a specified table.
     *
     * @param mixed $chargeId The ID associated with the charge.
     * @param bool $action Optional parameter that determines whether to insert the object into the table.
     * @return mixed Returns an object, or if action is true, the result of inserting the object into a table.
     * 
     * @access public
     */
    
    public function prepareInsertCharge($chargeId, $action = false)
    {
        $obj = (object) [];
        $obj->chargeId = $chargeId;
        return ($action) ? $this->insertObject(Config::TABLE_NAME_CHARGES, $obj) : $obj;
    }

    public function selectRefund($refundId): array
    {
        $stmt = "SELECT DISTINCT * FROM " . Config::TABLE_NAME_CHARGES . " WHERE refundId = :refundId";
        $result = $this->db->executeQueryPrepared($stmt, ['refundId' => $refundId], 2);
        return (empty($result)) ? [] : $result;
    }

    public function selectRefunds($chargeId, $null = false): array
    {
        $stmt = "SELECT DISTINCT * FROM " . Config::TABLE_NAME_CHARGES . " WHERE chargeId = :chargeId";
        $stmt .= !$null ? " AND refundId != NULL" : "";
        $result = $this->db->executeQueryPrepared($stmt, ['chargeId' => $chargeId], 2);
        return (empty($result)) ? [] : $result;
    }

    public function deleteOrder($paymentId): void
    {
        $stmt = "DELETE FROM " . Config::TABLE_NAME_ORDER . " WHERE paymentId = :paymentId";
        $this->db->executeQueryPrepared($stmt, ['paymentId' => $paymentId], 3);
    }

    public function deleteNotification($id): void
    {
        $stmt = "DELETE FROM " . Config::TABLE_NAME_NOTIFICATION . " WHERE id = :id";
        $this->db->executeQueryPrepared($stmt, ['id' => $id], 3);
    }

    public function deleteOldNotifications(): void
    {
        $stmt = "DELETE FROM " . Config::TABLE_NAME_NOTIFICATION . " WHERE DATEDIFF(CURRENT_DATE, timestamp) > 30";
        $this->db->executeQueryPrepared($stmt, [], 3);
    }
    /**
     * Selects an order from a specified table based on the order ID.
     *
     * @param mixed $kBestellung The ID of the order to be selected.
     * @return mixed The selected order associated with the provided ID, or a boolean false if no order is found.
     * 
     * @access public
     */
    public function selectOrder($kBestellung)
    {
        return $this->db->select(Config::TABLE_NAME_ORDER, 'kBestellung', $kBestellung);
    }

    public function selectTotal(): int
    {
        $result = $this->db->executeQueryPrepared('SELECT 1 FROM ' . Config::TABLE_NAME_ORDER, [], 3);
        return (empty($result)) ? 0 : $result;
    }

    public function selectPaymentsPaged($offset, $limit): array
    {
        $stmt = "SELECT * FROM " . Config::TABLE_NAME_ORDER . " WHERE kBestellung > 0 ORDER BY createdAt DESC LIMIT :limit OFFSET :offset";
        $result = $this->db->executeQueryPrepared($stmt, ['offset' => $offset, 'limit' => $limit], 2);
        return (empty($result)) ? [] : $result;
    }

    public function selectPaymentsSearched($_search): array
    {
        $_input = str_replace(",", ".", htmlspecialchars($_search));
        $input = mb_convert_encoding($_input, 'ISO-8859-1', 'UTF-8');
        
        $stmt = "SELECT * FROM " . Config::TABLE_NAME_ORDER . " WHERE cBestellNr LIKE :cBestellNr OR paymentId LIKE :paymentId OR status LIKE :status OR total LIKE :total";
        $this->debug($stmt);
        $result = $this->db->executeQueryPrepared($stmt, ['cBestellNr' => "%".$input."%", 'paymentId' => "%".$input."%", 'status' => "%".$input."%", 'total' => "%".$input."%"], 2);
        return (empty($result)) ? [] : $result;
    }

    //NotificationURL
    public function getLinkNotificationUrl(): string
    {
        return $this->getLinkUrl("notification");
    }

    //WebhookURL
    public function getLinkWebhookUrl(): string
    {
        return $this->getLinkUrl("webhook");
    }

    //ReturnURL
    public function getLinkReturnUrl(): string
    {
        return $this->getLinkUrl("return");
    }

    //CancelURL
    public function getLinkCancelUrl(): string
    {
        return $this->getLinkUrl("cancel");
    }

    //EmbeddedURL
    public function getLinkEmbeddedUrl(): string
    {
        return $this->getLinkUrl("embedded");
    }
    
    private function getLinkUrl($name): ?string
    {
        $kPlugin = Config::getInstance()->getPlugin()->getID();
        $kSprache = $this->getLanguage();
        $queryPrepared = "SELECT * FROM tpluginlinkdatei tpl, tseo ts WHERE ts.cKey = 'kLink' AND ts.kKey = tpl.kLink AND tpl.kPlugin = :kPlugin AND ts.kSprache = :kSprache AND tpl.cDatei LIKE '" . $name . "%'";
        $result = $this->db->executeQueryPrepared($queryPrepared, ['kPlugin' => $kPlugin, 'kSprache' => $kSprache], 1);
        if (!empty($result)) {
            return Shop::getURL(true) . '/' . $result->cSeo;
        }
        return null;
    }

    //AbortURL
    public function getAbortUrl(): string
    {
        return Shop::getURL(true) . '/' . $this->getUrlName(LINKTYP_BESTELLVORGANG) . "?editZahlungsart=1";
    }

    //TermsURL
    public function getTermsUrl(): string
    {
        return Shop::getURL(true) . '/' . $this->getUrlName(LINKTYP_AGB);
    }

    //MerchantTermsURL
    public function getMerchantTermsUrl(): string
    {
        return Shop::getURL(true) . '/' . $this->getUrlName(LINKTYP_DATENSCHUTZ);
    }

    //CheckoutURL
    public function getCheckoutUrl(): string
    {
        return $this->getLinkUrl("embedded");
    }

    private function getUrlName(int $type): ?string
    {
        $kSprache = $this->getLanguage();
        if (!empty($kSprache)) {
            $queryPrepared = "SELECT * FROM tlink l, tseo s WHERE l.kLink= s.kKey AND l.nLinkart = :nLinkart AND s.cKey = 'kLink' AND s.kSprache = :kSprache";
            $result = $this->db->executeQueryPrepared($queryPrepared, ['kSprache' => $kSprache, 'nLinkart' => $type], 1);
            if (!empty($result)) {
                return $result->cSeo;
            }
        }
        return null;
    }

    private function getLanguage(): int
    {
        $kSprache = Shop::getLanguage(false);
        if ($kSprache <= 0) {
            $kSprache = Shop::Lang()->getDefaultLanguage()->kSprache;
        }
        return $kSprache;
    }

    public function findNotificationById($id): ?\stdClass
    {
        return $this->db->select(Config::TABLE_NAME_NOTIFICATION, 'id', $id);
    }
}
