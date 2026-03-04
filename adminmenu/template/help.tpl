{strip}
    <div class="s360-help">
        <h2>{__("Einstellungen")}</h2>
        <h3>{__("Zahlungsart")}</h3>
        {if isset($duringOrder) && $duringOrder==false}
            <div class="alert alert-warning">{__("'Zahlung vor Bestellabschluss' ist nicht aktiviert! Stellen Sie die Option auf 'Ja', um die Zahlungsart verwenden zu können.")}</div>
        {/if}
        {if isset($apiConfig) && $apiConfig->apiKey!=='' && isset($checkoutKey) && $checkoutKey!==''}
            <div class="alert alert-success">{__("Nets Easy ist als Zahlungsart konfiguriert.")}</div>
            <p>{__("Überprüfen Sie die von Ihnen hinterlegten Einstellungen zur Zahlungsart.")}</p>
            <table class="table table-condensed">
                <tr><td>{$apiConfig->mode|ucfirst}</td><td>{$apiConfig->apiKey|truncate:40:0}*****</td><td>{$checkoutKey}</td></tr>
            </table>
        {else}
            <div class="alert alert-warning">{__("Bitte tragen Sie Ihre API-Keys unter Einstellungen ein.")}</div>
            <ul>
                <li>{__("Registrieren Sie sich bei")} <a href="https://portal.dibspayment.eu/integration"><strong>Nets Easy</strong></a></li>
                <li>{__("Loggen Sie sich in den Account ein und wechseln Sie zum Menüpunkt Company > Integration.")}</li>
                <li>{__("Übertragen Sie nun die Secret-Keys für den Sandbox- und Live-Modus in die zugehörigen Konfigurationsfelder im Reiter Einstellungen.")}</li>
            </ul>
        {/if}
        <div><a href="{$paymentMethodsUrl}" class="btn btn-primary">{__("Zu den Zahlungsarten")}</a></div>
        <hr>
        <h3>{__("Versandart")}</h3>
        {if isset($versandarten)}
            <div class="alert alert-success">{__("Nets Easy ist in Versandarten aktiviert.")}</div>
            <p>{__("Überprüfen Sie die von Ihnen hinterlegten Einstellungen zur Versandart.")}</p>
            <table class="table table-condensed">
                <thead><td>{__("Versandart")}</td><td>{__("Länder")}</td></thead>
                {foreach $versandarten as $versandart}
                    <tr><td>{$versandart->cName} ({$versandart->zaName})</td><td>{$versandart->cLaender}</td></tr>
                {/foreach}
            </table>
        {else}
            <div class="alert alert-warning">{__("Nets Easy ist für keine Versandart aktiviert. Bitte aktivieren Sie unter Versandarten Nets Easy als Zahlungsart für mindestens eine Versandart.")}</div>
        {/if}
        <div><a href="{$shippingMethodsUrl}" class="btn btn-primary">{__("Zu den Versandarten")}</a></div>
        <hr>
        <h3>{__("Endpunkte")}</h3>
        {if isset($webhookLink) && $webhookLink!==null}
            <div class="alert alert-info">{__("Webhook-Link")}: {$webhookLink}</div>
        {else}
            <div class="alert alert-warning">{__("Webhook-Link")}: {__("Der Webhook-Link wurde nicht gefunden, Webhooks können nicht empfangen werden!")}</div>
        {/if}
        
        {if isset($notificationLink) && $notificationLink!==null}
            <div class="alert alert-info">{__("Notification-Link")}: {$notificationLink}</div>
        {else}
            <div class="alert alert-warning">{__("Notification-Link")}: {__("Der Notification-Link wurde nicht gefunden, Notifications können nicht abgerufen werden!")}</div>
        {/if}

        {if isset($returnLink) && $returnLink!==null}
            <div class="alert alert-info">{__("Return-Link")}: {$returnLink}</div>
        {else}
            <div class="alert alert-warning">{__("Return-Link")}: {__("Der Return-Link wurde nicht gefunden, Zahlungen können nicht verarbeitet werden!")}</div>
        {/if}

        {if isset($cancelLink) && $cancelLink!==null}
            <div class="alert alert-info">{__("Cancel-Link")}: {$cancelLink}</div>
        {else}
            <div class="alert alert-warning">{__("Cancel-Link")}: {__("Der Cancel-Link wurde nicht gefunden, Abbrüche können nicht verarbeitet werden!")}</div>
        {/if}
        <div class="text-center">
            <p>{__("Eine ausführliche Dokumentation zur Einrichtung und Betrieb des Plugins finden Sie in unserem")} <a href="https://solution360.atlassian.net/wiki/spaces/S360DOKU/pages/3659431939/Nets+Easy+JTL-Shop+5">{__("Wiki")}</a>.</p>
        </div>
    </div>
{/strip}
