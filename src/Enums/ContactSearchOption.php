<?php

declare(strict_types=1);

namespace Qopli\NmbrsAccountingApi\Enums;

/**
 * `ContactSearchOption` uit Contact.asmx?WSDL.
 */
enum ContactSearchOption: string
{
    case All         = 'All';
    case Name        = 'Name';
    case City        = 'City';
    case Postcode    = 'Postcode';
    case Tag         = 'Tag';
    case Email       = 'Email';
    case Website     = 'Website';
    case Phone       = 'Phone';
    case Code        = 'Code';
    case CocNumber   = 'CoCNumber';
    case VatNumber   = 'VATNumber';
    case BankAccount = 'BankAccount';
    case Id          = 'ID';
    case ContactType = 'ContactType';
    case Hid         = 'HID';
}
