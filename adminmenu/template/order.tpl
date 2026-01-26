{strip}
    <div class="modal fade" id="order-modal" tabindex="-1" role="dialog" aria-hidden="true" data-keyboard="false" data-backdrop="static">
        <div class="modal-dialog modal-dialog-centered modal-xl" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h3 class="modal-title"></h3>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <div class="modal-body">
                    {if $debugBackend}
                        <div class="row">
                            <div class="col-md-12">
                                <div class="card">
                                    <div class="card-header">
                                        <h3 class="panel-title">{__("titleRawData")}</h3>
                                    </div>
                                    <div class="card-body">{$paymentJson}</div>
                                </div>
                            </div>
                        </div>
                    {/if}
                    <div class="row">
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-body">
                                    {if isset($thePayment->getConsumer()->getPrivatePerson())}
                                        <strong>{$thePayment->getConsumer()->getPrivatePerson()->getFirstName()} {$thePayment->getConsumer()->getPrivatePerson()->getLastName()}</strong>
                                        <div>{$thePayment->getConsumer()->getPrivatePerson()->getEmail()}</div>
                                        {if isset($thePayment->getConsumer()->getPrivatePerson()->getPhoneNumber())}
                                            <div>{$thePayment->getConsumer()->getPrivatePerson()->getPhoneNumber()->getPrefix()} {$thePayment->getConsumer()->getPrivatePerson()->getPhoneNumber()->getNumber()}</div>
                                        {/if}

                                    {/if}


                                    {if isset($thePayment->getConsumer()->getCompany()) }
                                        <strong>{$thePayment->getConsumer()->getCompany()->getName()}</strong>
                                        <div>{$thePayment->getConsumer()->getCompany()->getContactDetails()->getFirstName()} {$thePayment->getConsumer()->getCompany()->getContactDetails()->getLastName()}</div>
                                        <div>{$thePayment->getConsumer()->getCompany()->getContactDetails()->getEmail()}</div>
                                        {if isset($thePayment->getConsumer()->getCompany()->getContactDetails()->getPhoneNumber())}
                                            <div>{$thePayment->getConsumer()->getCompany()->getContactDetails()->getPhoneNumber()->getPrefix()} {$thePayment->getConsumer()->getCompany()->getContactDetails()->getPhoneNumber()->getNumber()}</div>
                                        {/if}
                                    {/if}
                                </div>
                            </div>
                        </div>
                        {if isset($thePayment->getConsumer()->getBillingAddress())}
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-body">
                                        <h3>{__("Rechnungsadresse")}</h3>
                                        {if isset($thePayment->getConsumer()->getBillingAddress()->getAddressLine1())}
                                            <div>{$thePayment->getConsumer()->getBillingAddress()->getAddressLine1()}</div>
                                        {/if}
                                        <div>{$thePayment->getConsumer()->getBillingAddress()->getPostalCode()} {$thePayment->getConsumer()->getBillingAddress()->getCity()}</div>
                                        <div>{$thePayment->getConsumer()->getBillingAddress()->getCountry()}</div>
                                        {if isset($thePayment->getConsumer()->getBillingAddress()->getReceiverLine())}
                                            <div>{__("Empfänger")}: {$thePayment->getConsumer()->getBillingAddress()->getReceiverLine()}</div>
                                        {/if}
                                    </div>
                                </div>
                            </div>
                        {/if}
                    </div>    
                    <div class="row">    
                        {if isset($thePayment->getPaymentDetails())}
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-body">
                                        <h3>{__("Zahlungsinformationen")}</h3>
                                        {if isset($thePayment->getPaymentDetails()->getPaymentType())}
                                            <div>{__("Zahlungsart")}: {$thePayment->getPaymentDetails()->getPaymentType()}</div>
                                        {/if}
                                        {if isset($thePayment->getPaymentDetails()->getPaymentMethod())}
                                            <div>{__("Methode")}: {$thePayment->getPaymentDetails()->getPaymentMethod()}</div>
                                        {/if}
                                        {if isset($thePayment->getPaymentDetails()->getCardDetails())}<div>
                                                {if isset($thePayment->getPaymentDetails()->getCardDetails()->getMaskedPan())}
                                                    <div>{__("PAN")}: {$thePayment->getPaymentDetails()->getCardDetails()->getMaskedPan()}</div>
                                                {/if}
                                                {if isset($thePayment->getPaymentDetails()->getCardDetails()->getExpiryDate())}
                                                    <div>{__("Expiry Date")}: {$thePayment->getPaymentDetails()->getCardDetails()->getExpiryDate()}</div>
                                                {/if}
                                            </div>
                                        {/if}
                                    </div>
                                </div>
                            </div>
                        {/if}
                        {if isset($thePayment->getConsumer()->getShippingAddress())}
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-body">
                                        <h3>{__("Versandadresse")}</h3>
                                        {if isset($thePayment->getConsumer()->getShippingAddress()->getAddressLine1())}
                                            <div>{$thePayment->getConsumer()->getShippingAddress()->getAddressLine1()}</div>
                                        {/if}
                                        <div>{$thePayment->getConsumer()->getShippingAddress()->getPostalCode()} {$thePayment->getConsumer()->getShippingAddress()->getCity()}</div>
                                        <div>{$thePayment->getConsumer()->getShippingAddress()->getCountry()}</div>
                                        {if isset($thePayment->getConsumer()->getShippingAddress()->getReceiverLine())}
                                            <div>{__("Empfänger:")} {$thePayment->getConsumer()->getShippingAddress()->getReceiverLine()}</div>
                                        {/if}
                                    </div>
                                </div>
                            </div>
                        {/if}
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-body">
                                    {__("txtState")}: {$dbPayment->status|ucfirst}
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-body text-right">
                                    {__("txtPaymentId")}: {$dbPayment->paymentId}
                                </div>
                            </div>
                        </div>
                    </div>
                    {if empty($jtlOrderItems)}
                        <div class="row">
                            <div class="col-md-12">
                                <div class="alert alert-warning">
                                    {__("messageJtlOrderItemsNotFound")}
                                </div>
                            </div>
                        </div>   
                    {else}
                        <div class="row">
                            <div class="col-md-12">
                                <div class="card">
                                    <div class="card-body">

                                        <table class="table table table-striped small">
                                            <thead>
                                                <tr>
                                                    <th><input type="checkbox" class="wkpos-all" onclick="activateAllButton();"></th>
                                                    <th>{__("titleQuantity")}</th>
                                                    <th>{__("titleUnit")}</th>
                                                    <th>{__("titleSku")}</th>
                                                    <th>{__("titleName")}</th>
                                                    <th>{__("titleNet")}</th>
                                                    <th>{__("titleTotalNet")}</th>
                                                    <th>{__("titleVat")} &percnt;</th>
                                                    <th>{__("titleVat")}</th>
                                                    <th>{__("titleGrossTotal")}</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                {foreach $jtlOrderItems as $key => $item}
                                                    <tr>
                                                        <td>{if $item->getQuantity()>0}<input class="wkpos" type="checkbox" data-wkpos="{$key}" {if $item->getQuantity()==0}disabled{/if} onclick="activateCheckboxButton();">{/if}</td>
                                                        <td><input id="qty_{$key}" value="{$item->getQuantity()}" {if $item->getQuantity()==0}disabled{/if}>/{$item->getOriginalQuantity()}</td>
                                                        <td>{$item->getUnit()}</td>
                                                        <td>{$item->getReference()}</td>
                                                        <td>{$item->getName()}</td>
                                                        <td>{$item->getUnitPrice()|string_format:"%.2f"} </td>
                                                        <td>{$item->getNetTotalAmount()|string_format:"%.2f"}</td>
                                                        <td>{$item->getTaxRate()|string_format:"%.2f"}</td>
                                                        <td>{$item->getTaxAmount()|string_format:"%.2f"}</td>
                                                        <td>{$item->getGrossTotalAmount()|string_format:"%.2f"}</td>
                                                    </tr>
                                                {/foreach}
                                            </tbody>
                                            <tfoot>
                                                <tr>
                                                    <td colspan="3"><i>{__("msgAllPricesIn")} {$dbPayment->currency}</i></td>
                                                    <td colspan="7" class="text-right"><h3>{__("Betrag")}: {$jtlOrderTotalAmount|string_format:"%.2f"}</h3></td>
                                                </tr>
                                                {if isset($dbPayment->actions->partialcharge)}
                                                    <tr>
                                                        <td colspan="10" class="text-right"><button class="btn btn-primary partialcharge-button" onclick="confirmPartialChargePayment('{$dbPayment->paymentId}');" href="#" title="{__("btnPartialCharge")}" disabled><i class="fa fa-fw fa-dollar"></i> {__("btnPartialCharge")}</button></td>
                                                    </tr>
                                                {/if}
                                            </tfoot>
                                        </table>

                                    </div>
                                </div>
                            </div>
                        </div>
                        {if !empty($thePayment->getCharges())}
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="card">
                                        <div class="card-body">
                                            {foreach $thePayment->getCharges() as $chargeId => $charge}
                                                {assign var=totalQty value=0}
                                                <h3>{__("ChargeId")}: {$chargeId}</h3>
                                                <table class="table table table-striped small">
                                                    <thead>
                                                        <tr>
                                                            <th><input type="checkbox" class="wkpos-all-{$chargeId}"  onclick="activateAllButton('{$chargeId}');"></th>
                                                            <th>{__("titleQuantity")}</th>
                                                            <th>{__("titleUnit")}</th>
                                                            <th>{__("titleSku")}</th>
                                                            <th>{__("titleName")}</th>
                                                            <th>{__("titleNet")}</th>
                                                            <th>{__("titleTotalNet")}</th>
                                                            <th>{__("titleVat")} &percnt;</th>
                                                            <th>{__("titleVat")}</th>
                                                            <th>{__("titleGrossTotal")}</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        {foreach $charge->getOrderItems() as $wkpos => $item}
                                                            {assign var=totalQty value=$totalQty+$item->getQuantity()}
                                                            <tr>
                                                                <td>{if $item->getQuantity()>0}<input class="wkpos-{$chargeId}" type="checkbox" data-wkpos="{$wkpos}" {if $item->getQuantity()==0}disabled{/if} onclick="activateCheckboxButton('{$chargeId}');">{/if}</td>
                                                                <td><input id="qty_{$wkpos}_{$chargeId}" value="{$item->getQuantity()}" {if $item->getQuantity()==0}disabled{/if}>/{$item->getOriginalQuantity()}</td>
                                                                <td>{$item->getUnit()}</td>
                                                                <td>{$item->getReference()}</td>
                                                                <td>{$item->getName()}</td>
                                                                <td>{$item->getUnitPrice()|string_format:"%.2f"} </td>
                                                                <td>{$item->getNetTotalAmount()|string_format:"%.2f"}</td>
                                                                <td>{$item->getTaxRate()|string_format:"%.2f"}</td>
                                                                <td>{$item->getTaxAmount()|string_format:"%.2f"}</td>
                                                                <td>{$item->getGrossTotalAmount()|string_format:"%.2f"}</td>
                                                            </tr>
                                                        {/foreach}
                                                    </tbody>
                                                    <tfoot>
                                                        <tr>
                                                            <td colspan="3"><i>{__("msgAllPricesIn")} {$dbPayment->currency}</i></td>
                                                            <td colspan="7" class="text-right"><h3>{__("Betrag")}: {$charge->getAmount()|string_format:"%.2f"}</h3></td>
                                                        </tr>
                                                        {if $totalQty>0}
                                                            <tr>
                                                                <td colspan="10" class="text-right"><button class="btn btn-warning partialrefund-button-{$chargeId}" onclick="confirmPartialRefundPayment('{$dbPayment->paymentId}', '{$chargeId}');" href="#" title="{__("btnPartialRefund")}" disabled><i class="fa fa-fw fa-rotate-left"></i> {__("btnPartialRefund")}</button></td>
                                                            </tr>
                                                        {/if}
                                                    </tfoot>
                                                </table>
                                            {/foreach}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        {/if}
                        {if !empty($thePayment->getRefunds())}
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="card">
                                        <div class="card-body">
                                            {foreach $thePayment->getRefunds() as $refundId => $refund}
                                                <h3>{__("RefundId")}: {$refundId} ({$refund->getState()})</h3>

                                                <table class="table table table-striped small">
                                                    <thead>
                                                        <tr>
                                                            <th></th>
                                                            <th>{__("titleQuantity")}</th>
                                                            <th>{__("titleUnit")}</th>
                                                            <th>{__("titleSku")}</th>
                                                            <th>{__("titleName")}</th>
                                                            <th>{__("titleNet")}</th>
                                                            <th>{__("titleTotalNet")}</th>
                                                            <th>{__("titleVat")} &percnt;</th>
                                                            <th>{__("titleVat")}</th>
                                                            <th>{__("titleGrossTotal")}</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        {foreach $refund->getOrderItems() as $key => $item}
                                                            <tr>
                                                                <td></td>
                                                                <td><input id="qty_{$key}" value="{$item->getQuantity()}" disabled>/{$item->getOriginalQuantity()}</td>
                                                                <td>{$item->getUnit()}</td>
                                                                <td>{$item->getReference()}</td>
                                                                <td>{$item->getName()}</td>
                                                                <td>{$item->getUnitPrice()|string_format:"%.2f"}</td>
                                                                <td>{$item->getNetTotalAmount()|string_format:"%.2f"}</td>
                                                                <td>{$item->getTaxRate()|string_format:"%.2f"}</td>
                                                                <td>{$item->getTaxAmount()|string_format:"%.2f"}</td>
                                                                <td>{$item->getGrossTotalAmount()|string_format:"%.2f"}</td>
                                                            </tr>
                                                        {/foreach}
                                                    </tbody>
                                                    <tfoot>
                                                        <tr>
                                                            <td colspan="3"><i>{__("Alle Preisangaben in ")}{$dbPayment->currency}</i></td>
                                                            <td colspan="7" class="text-right"><h3>{__("Betrag")}: {$refund->getAmount()|string_format:"%.2f"}</h3></td>
                                                        </tr>
                                                        {if $refund->getState()==='Pending'}
                                                            <tr>
                                                                <td colspan="10" class="text-right"><button class="btn btn-warning cancelendingrefund-button-{$chargeId}" onclick="confirmCancelPendingRefund('{$refundId}');" href="#" title="{__("btnCancelPendingRefund")}"><i class="fa fa-fw fa-rotate-left"></i> {__("btnCancelPendingRefund")}</button></td>
                                                            </tr>
                                                        {/if}
                                                    </tfoot>
                                                </table>
                                            {/foreach}
                                        </div>
                                    </div> 
                                </div>
                            </div>
                        {/if}
                    {/if}
                    <div class="modal-footer">
                        <div class="row">
                            <div class="col-2">
                                <button type="button" class="btn btn-primary" data-dismiss="modal">{__("btnClose")}</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
{/strip}