<?php

declare(strict_types=1);

namespace Qopli\NmbrsAccountingApi\Data;

use Qopli\NmbrsAccountingApi\Enums\ContactType;
use SensitiveParameter;

/**
 * Klant of leverancier. Nmbrs Accounting zoekt een bestaand contact eerst op `code`, dan op `fullName`.
 */
final readonly class Contact
{
    public function __construct(
        #[SensitiveParameter]
        public ?string $code = null,
        #[SensitiveParameter]
        public ?string $fullName = null,
        public ?string $countryCode = null,
        #[SensitiveParameter]
        public ?string $city = null,
        #[SensitiveParameter]
        public ?string $zipcode = null,
        #[SensitiveParameter]
        public ?string $addressLine1 = null,
        #[SensitiveParameter]
        public ?string $addressLine2 = null,
        #[SensitiveParameter]
        public ?string $emailAddress = null,
        #[SensitiveParameter]
        public ?string $cocNumber = null,
        #[SensitiveParameter]
        public ?string $vatNumber = null,
        public ?ContactType $type = null,
        #[SensitiveParameter]
        public ?string $bankAccount = null,
        #[SensitiveParameter]
        public ?string $bic = null,
    ) {
    }
}
