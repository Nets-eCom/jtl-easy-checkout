<?php
namespace Plugin\s360_netseasy_shop5\paymentmethod\Interfaces;

interface PaymentMethodConfigurable {
    public function getPaymentMethodConfiguration(): array;
    public function isSelectable(): bool;
}