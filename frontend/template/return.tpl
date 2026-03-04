<style>
    .s360-loading-indicator {
        background-color: white;
        position: absolute;
        z-index: 99999999;
        margin: auto;
        top: 0;
        left: 0;
        bottom: 0;
        right: 0;
    }
    .s360-loading-indicator .fa-spinner {
        position: relative;
        top: 30%;
        font-size: 96px;
    }
</style>
<script>
    (function ($) {

        $(document).ready(function () {

            var count = 0;
            var interval = 3000;
            var limit = 120000 / interval;
            var ival = setInterval(queryNotification, interval);

            function queryNotification() {
                $.ajax({
                    url: "{$ajaxNotificationEndpoint}",
                    method: 'POST',
                    data: {
                        paymentId: "{$paymentId}"
                    }
                }).done(function (data) {
                    if (data.result === "success") {
                        clearInterval(ival);
                        window.location.href = "{$returnUrl}";
                    }
                }).fail(function (jqXHR, textStatus) {
                    clearInterval(ival);
                }).always(function () {
                    count++;
                });
                if (count >= limit) {
                    clearInterval(ival);
                    window.location.href = "{$cancelUrl}";
                }
            }
        });
    })(jQuery);
</script>

<div class="s360-loading-indicator text-center">
    <div class="fa fa-spinner fa-pulse"></div>
    <h1>{$s360_waitingforpayment}</h1>
</div>