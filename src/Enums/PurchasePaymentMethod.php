<?php

declare(strict_types=1);

namespace Qopli\NmbrsAccountingApi\Enums;

/**
 * `PaymentMethod` uit PurchaseInvoices.xsd. Verkoop kent geen vaste lijst.
 */
enum PurchasePaymentMethod: string
{
    case ElectronicTransfer     = 'ElectronicTransfer';
    case DirectCollection       = 'DirectCollection';
    case Cash                   = 'Cash';
    case DebitCard              = 'DebitCard';
    case CreditCard             = 'CreditCard';
    case ReceivedElectronically = 'ReceivedElectronically';
    case ReceivedCash           = 'ReceivedCash';
    case ToSettle               = 'ToSettle';
    case PaidByEmployee         = 'PaidByEmployee';
}
