{strip}
    <script>
        window.__MSG = {
            'cancelPaymentSuccess': '{__('cancelPaymentSuccess')}',
            'chargePaymentSuccess': '{__('chargePaymentSuccess')}',
            'refundPaymentSuccess': '{__('refundPaymentSuccess')}',
            'cancelPendingRefundSuccess': '{__('cancelPendingRefundSuccess')}'
        };
    </script>
    <link rel="stylesheet" type="text/css" href="{$AdminmenuURL}css/admin.css">
    <script type="text/javascript" src="{$AdminmenuURL}js/admin.js" async="async"></script>
    <script type="text/javascript">window.ajaxEndpoint = '{$AdminPluginURL}&isAjax=1';</script>

    <div>
        <div class="alert alert-warning"><b>{__("splittingWarningHeading")}</b><br>{__("splittingWarningText")}</div>
        <div id="s360-message"></div>
        <div id="s360-paymethod-orders">

            <div class="">
                <div class="col-xs-12">
                    <div class="search-toolbar mb-3">
                        <div class="form-row">
                            <div class="col-sm-auto mb-2">
                                <input id="s360-search" type="text" class="form-control" placeholder="{__("inputSearchPlaceholder")}">
                            </div>
                            <span class="col-sm-auto">
                                <button id="s360-search-button" class="btn btn-primary btn-block" type="button"><i class="fal fa-search"></i></button>
                            </span>
                        </div>
                    </div>
                    <table id="s360-order-table" class="table table-striped">
                        <thead>
                            <tr>
                                <th>{__("titlePaymentId")}</th>
                                <th>{__("titleOrderNbr")}</th>
                                <th>{__("titleOrderAmount")}</th>
                                <th class="text-center">{__("titleReservedAmount")}</th>
                                <th class="text-center">{__("titleChargedAmount")}</th>
                                <th class="text-center">{__("titleRefundedAmount")}</th>
                                <th>{__("txtState")}</th>
                                <th>{__("titleState")}</th>
                                <th>{__("titleActions")}</th>
                            </tr>
                        </thead>
                        <tbody id="s360-order-list">
                            {* See orders_inc.tpl for content *}
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="text-center">
                <div class="pagination justify-content-center" id="pagination" data-page="{$page}" aria-label="Page navigation">
                    <div class="btn btn-group">
                        <button id="page-item-first" class="btn btn-default"><i class="fas fa-fast-backward" aria-hidden="true"></i></button>
                        <button id="page-item-prev" class="btn btn-default"><i class="fas fa-backward" aria-hidden="true"></i></button>
                        <button id="page-item-current" class="btn btn-default"><select id="page-select"></select></button>
                        <button id="page-search-reset" class=" btn btn-default"><span>{__("btnReset")}</span></button>
                        <button id="page-item-next" class="btn btn-default"><i class="fas fa-forward" aria-hidden="true"></i></button>
                        <button id="page-item-last" class="btn btn-default"><i class="fas fa-fast-forward" aria-hidden="true"></i></button>
                    </div>
                </div>
            </div>
            <div class="row" id="s360-modal"></div>
            <div class="row" id="s360-confirm">
                <div class="modal fade" id="confirm-modal" tabindex="-1" role="dialog" aria-hidden="true" data-keyboard="false" data-backdrop="static">
                    <div class="modal-dialog modal-dialog-centered" role="document">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h4 class="modal-title">{__("titleConfirmation")}</h4>
                            </div>
                            <div class="modal-body element charge" style="display:none;">{__("msgConfirmCompleteCharge")}</div>
                            <div class="modal-body element partialcharge" style="display:none;">{__("msgConfirmPartialCharge")}</div>
                            <div class="modal-body element cancel" style="display:none;">{__("msgConfirmCancelPayment")}</div>
                            <div class="modal-body element refund" style="display:none;">{__("msgConfirmCompleteRefund")}</div>
                            <div class="modal-body element partialrefund" style="display:none;">{__("msgConfirmPartialRefund")}</div>
                            <div class="modal-body element cancelpendingrefund" style="display:none;">{__("msgConfirmCancelPendingRefund")}</div>

                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" onclick="confirmAbort();">{__("btnNo")}</button>
                                <button type="button" class="btn btn-primary element charge" style="display:none;" id="s360-confirmed-charge">{__("btnCharge")}</button>
                                <button type="button" class="btn btn-primary element partialcharge" style="display:none;" id="s360-confirmed-partialcharge">{__("btnPartialCharge")}</button>
                                <button type="button" class="btn btn-danger element refund" style="display:none;" id="s360-confirmed-refund">{__("btnRefund")}</button>
                                <button type="button" class="btn btn-danger element partialrefund" style="display:none;" id="s360-confirmed-partialrefund">{__("btnPartialRefund")}</button>
                                <button type="button" class="btn btn-danger element cancel" style="display:none;" id="s360-confirmed-cancel">{__("btnCancel")}</button>
                                <button type="button" class="btn btn-danger element cancelpendingrefund" style="display:none;" id="s360-confirmed-cancelpendingrefund">{__("btnCancelPendingRefund")}</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="s360-loading-indicator text-center" style="display:none;">
                <div class="fa fa-spinner fa-pulse"></div>
            </div>
        </div>
    </div>
{/strip}

