<?php

declare(strict_types=1);

namespace Qopli\NmbrsAccountingApi\Enums;

/**
 * `ContactType` uit SalesInvoices.xsd en PurchaseInvoices.xsd.
 */
enum ContactType: string
{
    case Person  = 'Person';
    case Company = 'Company';
}
