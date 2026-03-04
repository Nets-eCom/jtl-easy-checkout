{strip}
    {if isset($maxpage)}
        <tr id="maxpage" data-maxpage="{$maxpage}" class="hidden"></tr>
    {/if}
    {foreach $payments as $payment}
        <tr class="s360-order s360-state-{$payment->status}">
            <td>{$payment->paymentId}</td>
            <td>{$payment->cBestellNr}</td>
            <td>{$payment->total|string_format:"%.2f"} {$payment->currency}</td>
            <td class="text-center">{$payment->reservedAmount|string_format:"%.2f"} {$payment->currency}</td>
            <td class="text-center">{$payment->chargedAmount|string_format:"%.2f"} {$payment->currency}</td>
            <td class="text-center">{$payment->refundedAmount|string_format:"%.2f"} {$payment->currency}</td>
            <td>{$payment->internalStatus}</td>
            <td>{$payment->status}</td>
            <td>
                <div class="input-group actions">
                    <div class="btn-group input-group-btn">
                        {if isset($payment->actions)}
                            <button class="btn btn-default" onclick="showPaymentModal('{$payment->paymentId}');" title="{__("btnShow")}"><i class="fa fa-fw fa-eye"></i></button>
                            {if isset($payment->actions->charge)}<button class="btn btn-default" onclick="confirmChargePayment('{$payment->paymentId}');" href="#" title="{__("btnCharge")}"><i class="fa fa-fw fa-dollar"></i></button>{/if}
                            {if isset($payment->actions->refund)}<button class="btn btn-default" onclick="confirmRefundPayment('{$payment->paymentId}');" href="#" title="{__("btnRefund")}"><i class="fa fa-fw fa-rotate-left"></i></button>{/if}
                            {if isset($payment->actions->cancel->payment)}<button class="btn btn-default" onclick="confirmCancelPayment('{$payment->paymentId}');" href="#" title="{__("btnCancel")}"><i class="fa fa-fw fa-ban"></i></button>{/if}
                            {if isset($payment->actions->cancel->refund)}<button class="btn btn-default" onclick="confirmCancelPendingRefund('{$payment->paymentId}');" href="#" title="{__("btnCancelPendingRefund")}"><i class="fa fa-fw fa-pause-circle"></i></button>{/if}
                        {/if}
                    </div>
                </div>
            </td>
        </tr>
    {foreachelse}
        <tr>
            <td colspan="12"><i>{__("msgNoPayments")}</i></td>
        </tr>
    {/foreach}
{/strip}