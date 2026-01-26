function collectDataItems(chargeId = "") {
    var items = [];
    var inputSelector = 'input.wkpos';
    if (chargeId !== "") {
        inputSelector = 'input.wkpos-' + chargeId;
    }

    $(inputSelector).each(function () {
        if ($(this).prop('checked')) {
            var wkpos = $(this).data('wkpos');
            var qtySelector = "#qty_" + wkpos;
            if (chargeId !== "") {
                qtySelector += "_" + chargeId;
            }
            var qty = parseFloat($(qtySelector).val());

            if (qty > 0) {
                var item = {};
                item.wkpos = wkpos;
                item.qty = qty;
                items.push(item);
            }
        }
    });
    return items;
}


function confirmChargePayment(paymentId) {
    $(".modal").modal('hide');
    $('.charge').show();
    $('#s360-confirmed-charge').data("paymentId", paymentId);
    $('#confirm-modal').modal();
}
function confirmPartialChargePayment(paymentId) {
    $('.partialcharge').show();
    $('#s360-confirmed-partialcharge').data("paymentId", paymentId);
    $('#confirm-modal').modal();
}

function confirmCancelPayment(paymentId) {
    $(".modal").modal('hide');
    $('.cancel').show();
    $('#s360-confirmed-cancel').data("paymentId", paymentId);
    $('#confirm-modal').modal();
}

function confirmRefundPayment(paymentId) {
    $(".modal").modal('hide');
    $('.refund').show();
    $('#s360-confirmed-refund').data("paymentId", paymentId);
    $('#confirm-modal').modal();
}
function confirmPartialRefundPayment(paymentId, chargeId) {
    $('.partialrefund').show();
    $('#s360-confirmed-partialrefund').data("paymentId", paymentId);
    $('#s360-confirmed-partialrefund').data("chargeId", chargeId);
    $('#confirm-modal').modal();
}

function confirmCancelPendingRefund(refundId) {
    $('.cancelpendingrefund').show();
    $('#s360-confirmed-cancelpendingrefund').data("refundId", refundId);
    $('#confirm-modal').modal();
}

function confirmAbort() {
    $("#confirm-modal").modal('hide');
    $('.element').hide();
    $('#s360-confirmed-charge').data("paymentId", "");
    $('#s360-confirmed-partialcharge').data("paymentId", "");
    $('#s360-confirmed-refund').data("paymentId", "");
    $('#s360-confirmed-partialrefund').data("paymentId", "");
    $('#s360-confirmed-partialrefund').data("chargeId", "");
    $('#s360-confirmed-cancel').data("paymentId", "");
    $('#s360-confirmed-cancelpendingrefund').data("refundId", "");
    clearMessage();
}

function clearMessage() {
    var message = $('#s360-message');
    message.html('');
    return message;
}

function activateAllButton(id = "") {
    id = id ? "-" + id : id;

    var allChecked = $('.wkpos-all' + id).prop('checked');
    if (allChecked) {
        $('.wkpos' + id).prop('checked', true);
        id ? $('.partialrefund-button' + id).prop('disabled', false)
                : $('.partialcharge-button').prop('disabled', false);
    } else {
        $('.wkpos' + id).prop('checked', false);
        id ? $('.partialrefund-button' + id).prop('disabled', true)
                : $('.partialcharge-button').prop('disabled', true);
}
}

function activateCheckboxButton(id = "") {
    id = id ? "-" + id : id;

    id ? $('.partialrefund-button' + id).prop('disabled', true)
            : $('.partialcharge-button').prop('disabled', true);
    $(".wkpos" + id).each(function () {
        if ($(this).prop('checked')) {
            id ? $('.partialrefund-button' + id).prop('disabled', false)
                    : $('.partialcharge-button').prop('disabled', false);
        }
    });
}



function prepareLoadPayments(data, message, infoText) {
    $(".modal").modal('hide');
    var page = $("#pagination").data("page");
    loadPayments(page);
    if (data.result === 'success') {
        message.html('<div class="alert alert-success">' + infoText + '</div>');
    } else {
        message.html('<div class="alert alert-danger">' + data.message + '</div>');
    }
}

function performChargePayment(paymentId, items = []) {
    var message = clearMessage();
    $.ajax({
        url: window.ajaxEndpoint,
        method: 'POST',
        data: {
            action: 'performCharge',
            paymentId: paymentId,
            items: items
        }
    }).done(function (data) {
        prepareLoadPayments(data, message, window.__MSG['chargePaymentSuccess']);
    }).fail(function (jqXHR, textStatus) {
        message.html('<div class="alert alert-danger">Request error: ' + textStatus + '</div>');
    });
}

function performRefundPayment(paymentId, chargeId = "", items = []) {
    var message = clearMessage();
    $.ajax({
        url: window.ajaxEndpoint,
        method: 'POST',
        data: {
            action: 'performRefund',
            paymentId: paymentId,
            chargeId: chargeId,
            items: items
        }
    }).done(function (data) {
        prepareLoadPayments(data, message, window.__MSG['refundPaymentSuccess']);
    }).fail(function (jqXHR, textStatus) {
        message.html('<div class="alert alert-danger">Request error: ' + textStatus + '</div>');
    });
}

function performCancelPayment(paymentId) {
    var message = clearMessage();
    $.ajax({
        url: window.ajaxEndpoint,
        method: 'POST',
        data: {
            action: 'performCancel',
            paymentId: paymentId
        }
    }).done(function (data) {
        prepareLoadPayments(data, message, window.__MSG['cancelPaymentSuccess']);
    }).fail(function (jqXHR, textStatus) {
        message.html('<div class="alert alert-danger">Request error: ' + textStatus + '</div>');
    });
}

function performCancelPendingRefund(refundId) {
    var message = clearMessage();
    $.ajax({
        url: window.ajaxEndpoint,
        method: 'POST',
        data: {
            action: 'performCancelPendingRefund',
            refundId: refundId
        }
    }).done(function (data) {
        prepareLoadPayments(data, message, window.__MSG['cancelPendingRefundSuccess']);
    }).fail(function (jqXHR, textStatus) {
        message.html('<div class="alert alert-danger">Request error: ' + textStatus + '</div>');
    });
}

function prepareShowOrders(data, container, message, modal = false) {
    if (data.result === 'success') {
        container.html(data.html);
        if (modal)
            $("#order-modal").modal();
    } else {
        message.html('<div class="alert alert-danger">' + data.message + '</div>');
}
}

function showPaymentModal(paymentId) {
    var message = clearMessage();
    $.ajax({
        url: window.ajaxEndpoint,
        method: 'POST',
        data: {
            action: 'getPayment',
            paymentId: paymentId
        }
    }).done(function (data) {
        prepareShowOrders(data, $('#s360-modal'), message, true);
    }).fail(function (jqXHR, textStatus) {
        message.html('<div class="alert alert-danger">Request error: ' + textStatus + '</div>');
    });
}

function showLoader() {
    $('#s360-order-table').hide();
    $('.s360-loading-indicator').show();
}

function hideLoader() {
    $('.s360-loading-indicator').hide();
    $('#s360-order-table').show();
}

function loadPayments(page) {
    var message = clearMessage();
    $("#pagination").data("page", page); //set next page
    showLoader();
    $.ajax({
        url: window.ajaxEndpoint,
        method: 'POST',
        data: {
            action: 'loadPayments',
            page: page
        }
    }).done(function (data) {
        prepareShowOrders(data, $('#s360-order-list'), message);
    }).fail(function (jqXHR, textStatus) {
        message.html('<div class="alert alert-danger">Request error: ' + textStatus + '</div>');
    }).always(function () {
        hideLoader();
    });
}

function searchPayments(input) {
    var message = clearMessage();
    showLoader();
    $.ajax({
        url: window.ajaxEndpoint,
        method: 'POST',
        data: {
            action: 'searchPayments',
            search: input
        }
    }).done(function (data) {
        prepareShowOrders(data, $('#s360-order-list'), message);
    }).fail(function (jqXHR, textStatus) {
        message.html('<div class="alert alert-danger">Request error: ' + textStatus + '</div>');
    }).always(function () {
        hideLoader();
    });
}

(function ($) {

    $(document).ajaxComplete(function () {
        var page = $("#pagination").data("page");
        var maxpage = $("#maxpage").data("maxpage");
        if (page > 0 && maxpage > 0) {
            var i, options;
            for (i = 1; i <= maxpage; i++) {
                if (i === page) {
                    options += "<option data-page='" + i + "' selected>" + i + "</option>";
                } else {
                    options += "<option data-page='" + i + "'>" + i + "</option>";
                }
            }
            $("#page-select").html(options);
            $("#page-item-current").prop('disabled', false);
            if (page + 1 <= maxpage) {
                $("#page-item-last, #page-item-next").prop('disabled', false);
            }
            if (page - 1 >= 1) {
                $("#page-item-prev, #page-item-first").prop('disabled', false);
            }
        }

        $("#s360-confirmed-charge").unbind('click').bind('click', function (e) {
            e.preventDefault();
            $('.modal').modal('hide');
            $(".element").hide();
            var paymentId = $("#s360-confirmed-charge").data('paymentId');
            performChargePayment(paymentId);
        });

        $("#s360-confirmed-partialcharge").unbind('click').bind('click', function (e) {
            e.preventDefault();
            $('.modal').modal('hide');
            $(".element").hide();
            var paymentId = $("#s360-confirmed-partialcharge").data('paymentId');
            var items = collectDataItems();
            performChargePayment(paymentId, items);
        });

        $("#s360-confirmed-refund").unbind('click').bind('click', function (e) {
            e.preventDefault();
            $('.modal').modal('hide');
            $(".element").hide();
            var paymentId = $("#s360-confirmed-refund").data('paymentId');
            performRefundPayment(paymentId);
        });

        $("#s360-confirmed-partialrefund").unbind('click').bind('click', function (e) {
            e.preventDefault();
            $('.modal').modal('hide');
            $(".element").hide();
            var paymentId = $("#s360-confirmed-partialrefund").data('paymentId');
            var chargeId = $("#s360-confirmed-partialrefund").data('chargeId');
            var items = collectDataItems(chargeId);
            performRefundPayment(paymentId, chargeId, items);
        });

        $("#s360-confirmed-cancel").unbind('click').bind('click', function (e) {
            e.preventDefault();
            $('.modal').modal('hide');
            $(".element").hide();
            var paymentId = $("#s360-confirmed-cancel").data('paymentId');
            performCancelPayment(paymentId);
        });

        $("#s360-confirmed-cancelpendingrefund").unbind('click').bind('click', function (e) {
            e.preventDefault();
            $('.modal').modal('hide');
            $(".element").hide();
            var refundId = $("#s360-confirmed-cancelpendingrefund").data('refundId');
            performCancelPendingRefund(refundId);
        });


    });

    $(document).ready(function () {

        var pageitem = $('[id^=page-item-]');
        pageitem.prop('disabled', true);
        $("#page-search-reset").hide();
        var page = $("#pagination").data("page");
        loadPayments(page);

        $("#page-search-reset").click(function () {
            $("#page-search-reset").hide();
            pageitem.show();
            loadPayments(1);
        });

        $("#page-item-first").click(function () {
            pageitem.prop('disabled', true);
            loadPayments(1);
        });

        $("#page-item-prev").click(function () {
            pageitem.prop('disabled', true);
            var page = $("#pagination").data("page");
            if (page > 1) {
                loadPayments(page - 1);
            }
        });

        $("#page-select").change(function () {
            pageitem.prop('disabled', true);
            var page = $(this).find(':selected').data('page');
            loadPayments(page);
        });

        $("#page-item-next").click(function () {
            pageitem.prop('disabled', true);
            var page = $("#pagination").data("page");
            var maxpage = $("#maxpage").data("maxpage");
            if (page < maxpage) {
                loadPayments(page + 1);
            }
        });

        $("#page-item-last").click(function () {
            pageitem.prop('disabled', true);
            var maxpage = $("#maxpage").data("maxpage");
            loadPayments(maxpage);
        });

        $("#s360-search").bind('keyup', function (e) {
            if (e.keyCode === 13) {
                $("#s360-search-button").click();
            }
        });

        $("#s360-search-button").click(function () {
            var input = $("#s360-search").val();
            pageitem.hide();
            $("#page-search-reset").show();
            $("#pagination").data("page", 0);
            searchPayments(input);
            $("#s360-search").val('');
        });

    });

})(jQuery);
