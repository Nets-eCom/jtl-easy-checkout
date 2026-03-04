<div id="s360-netseasy-embeded-iframe"><!-- checkout iframe will be embedded here --></div>
<script type="text/javascript">
    document.addEventListener('DOMContentLoaded', function () {
        {if empty($s360netsEasyPaymentId)}
            {* New checkout / no given payment id *}
            var request = new XMLHttpRequest();
            request.open('GET', '{$s360embeddedEndpoint}?isAjax=1', true);
            request.onload = function () {
                const data = JSON.parse(this.response);
                if (!data.paymentId) {
                    var url = '{$s360netsEasyCancelUrl}';
                    if (data.errors) {
                        url += '?errors=' + data.errors;
                    }
                    window.location = url;
                } else if (data.paymentId) {
                    const checkoutOptions = {
                        checkoutKey: '{$s360netsEasyCheckoutKey}',
                        paymentId: data.paymentId,
                        {if isset($s360checkoutLanguage)}
                            language: '{$s360checkoutLanguage}',
                        {/if}
                        containerId: "s360-netseasy-embeded-iframe"
                    };
                    const checkout = new Dibs.Checkout(checkoutOptions);
                    checkout.on('payment-completed', function () {
                        window.location = '{$s360netsEasyReturnUrl}?paymentId=' + data.paymentId;
                    });
                }
            };
            request.onerror = function () {
                console.error('Nets Easy connection error!');
                window.location = '{$s360netsEasyAbortUrl}';
            };
            request.send();
        {else}
            {* Given payment id on return, we scroll the checkout into view.*}
            const checkoutOptions = {
                checkoutKey: '{$s360netsEasyCheckoutKey}',
                paymentId: '{$s360netsEasyPaymentId}',
                {if isset($s360checkoutLanguage)}
                    language: '{$s360checkoutLanguage}',
                {/if}
                containerId: "s360-netseasy-embeded-iframe"
            };
            const checkout = new Dibs.Checkout(checkoutOptions);
            checkout.on('payment-completed', function () {
                window.location = '{$s360netsEasyReturnUrl}?paymentId=' + '{$s360netsEasyPaymentId}';
            });
            document.getElementById("s360-netseasy-embeded-iframe").scrollIntoView();
        {/if}
    });
</script>
{if $s360mode==="sandbox"}
    <script src="https://test.checkout.dibspayment.eu/v1/checkout.js?v=1"></script>
{else}
    <script src="https://checkout.dibspayment.eu/v1/checkout.js?v=1"></script>
{/if}
