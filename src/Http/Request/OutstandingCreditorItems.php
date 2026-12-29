<?php

declare(strict_types=1);

namespace Qopli\NmbrsAccountingApi\Http\Request;

/**
 * Operatie OutstandingCreditorItems: openstaande posten bij crediteuren.
 */
final class OutstandingCreditorItems extends OutstandingItems
{
    protected const string OPERATION = 'OutstandingCreditorItems';
}
