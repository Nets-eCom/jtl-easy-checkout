<?php declare(strict_types=1);

namespace Plugin\s360_netseasy_shop5;

use Plugin\s360_netseasy_shop5\lib\EmbeddedCheckout;
use Plugin\s360_netseasy_shop5\lib\Controller\FrontendController;
use Plugin\s360_netseasy_shop5\lib\Controller\WebhookController;
use Plugin\s360_netseasy_shop5\lib\Controller\AdminController;

use JTL\Shop;
use JTL\Events\Dispatcher;
use JTL\Plugin\Bootstrapper;
use Plugin\s360_netseasy_shop5\lib\Controller\HookController;

use Throwable;

class Bootstrap extends Bootstrapper
{

    public function installed()
    {
        parent::installed();
        // Bug Workaround - JTL-Shop 5.0.0 does not clear cache when a plugin gets installed via the extension store
        Shop::Container()->getCache()->flushTags([CACHING_GROUP_CORE, CACHING_GROUP_LANGUAGE, CACHING_GROUP_LICENSES, CACHING_GROUP_PLUGIN, CACHING_GROUP_BOX]);
    }

    public function updated($oldVersion, $newVersion)
    {
        parent::updated($oldVersion, $newVersion);
        // Bug Workaround - JTL-Shop 5.0.0 does not clear cache when a plugin gets installed via the extension store
        Shop::Container()->getCache()->flushTags([CACHING_GROUP_CORE, CACHING_GROUP_LANGUAGE, CACHING_GROUP_LICENSES, CACHING_GROUP_PLUGIN, CACHING_GROUP_BOX]);
    }
    
    public function prepareFrontend(\JTL\Link\LinkInterface $link, \JTL\Smarty\JTLSmarty $smarty): bool {
        
        $handlerMapping = [
            'embedded.php' => ['controller' => EmbeddedCheckout::class, 'method' => 'embedded'],
            'cancel.php' => ['controller' => FrontendController::class, 'method' => 'cancel'],
            'webhook.php' => ['controller' => WebhookController::class, 'method' => 'webhook'],
            'return.php' => ['controller' => FrontendController::class, 'method' => 'return'],
            'notification.php' => ['controller' => FrontendController::class, 'method' => 'notification'],
        ];

        $handler = $link->getHandler();

        if (isset($handlerMapping[$handler])) {
            $controllerClass = $handlerMapping[$handler]['controller'];
            $method = $handlerMapping[$handler]['method'];

            try {
                Shop::set('netseasy_frontend_link', $method); // Set method name instead of handler
                (new $controllerClass())->$method();
            } catch (Throwable $t) {
                Shop::Container()->getLogService()->error("Exception in Frontendlink $handler: " . $t->getCode() . ': ' . $t->getMessage());
            }
        }

        return parent::prepareFrontend($link, $smarty);
    }

    public function boot(Dispatcher $dispatcher): void
    {
        // benötigt um embedded checkout einzubinden
        $dispatcher->listen(
            'shop.hook.' . \HOOK_SMARTY_OUTPUTFILTER,
            function (array $args) {
                try {
                    // Creating a new HookController with the provided arguments
                    $controller = new HookController(\HOOK_SMARTY_OUTPUTFILTER, $args);
                    $controller->handle();
                } catch (Throwable $th) {
                    // Logging the error information
                    Shop::Container()->getLogService()->error(
                        'Error ' . $th->getCode() . ':' . $th->getMessage() . ', Exception in Hook ' . \HOOK_SMARTY_OUTPUTFILTER
                    );
                }
            }
        );

        // benötigt zahlung/capture/charge prüfen
        $dispatcher->listen(
            'shop.hook.' . \HOOK_BESTELLUNGEN_XML_BEARBEITESET,
            function (array $args) {
                try {
                    // Creating a new HookController with the provided arguments
                    $controller = new HookController(\HOOK_BESTELLUNGEN_XML_BEARBEITESET, $args);
                    $controller->handle();
                } catch (Throwable $th) {
                    // Logging the error information
                    Shop::Container()->getLogService()->error(
                        'Error ' . $th->getCode() . ':' . $th->getMessage() . ', Exception in Hook ' . \HOOK_BESTELLUNGEN_XML_BEARBEITESET
                    );
                }
            }
        );
        
        $dispatcher->listen(
            'shop.hook.' . \HOOK_LASTJOBS_HOLEJOBS,
            function (array $args) {
                try {
                    // Creating a new HookController with the provided arguments
                    $controller = new HookController(\HOOK_LASTJOBS_HOLEJOBS, $args);
                    $controller->handle();
                } catch (Throwable $th) {
                    // Logging the error information
                    Shop::Container()->getLogService()->error(
                        'Error ' . $th->getCode() . ':' . $th->getMessage() . ', Exception in Hook ' . \HOOK_LASTJOBS_HOLEJOBS
                    );
                }
            }
        );        
        
        parent::boot($dispatcher);
    }
    
    public function renderAdminMenuTab(string $tabName, int $menuID, \JTL\Smarty\JTLSmarty $smarty): string
    {
        try {
            switch ($tabName) {
                case "Zahlungen":
                   return (new AdminController())->handle();
                default:
                    return parent::renderAdminMenuTab($tabName, $menuID, $smarty);
            }
        } catch (Throwable $th) {
            Shop::Container()->getLogService()->error('Error in ' . $tabName . ': ' .  print_r($th, true));
            return $th->getMessage();
        }
    }


    
}
