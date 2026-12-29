<?php

declare(strict_types=1);

namespace Qopli\NmbrsAccountingApi\Http\Request;

/**
 * Operatie OutstandingDebtorItems: openstaande posten bij debiteuren.
 */
final class OutstandingDebtorItems extends OutstandingItems
{
    protected const string OPERATION = 'OutstandingDebtorItems';
}
