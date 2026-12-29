<?php

declare(strict_types=1);

namespace Qopli\NmbrsAccountingApi\Enums;

/**
 * `ContactType` uit Contact.asmx?WSDL, zonder `None`.
 */
enum ContactRole: string
{
    case Customer = 'Customer';
    case Supplier = 'Supplier';
    case Both     = 'Both';
}
