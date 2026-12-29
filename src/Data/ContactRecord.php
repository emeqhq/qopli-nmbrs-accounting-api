<?php

declare(strict_types=1);

namespace Qopli\NmbrsAccountingApi\Data;

/**
 * Klant of leverancier zoals opgeslagen in de administratie.
 */
final readonly class ContactRecord
{
    public function __construct(
        public string $id,
        public string $code,
        public string $name,
        public string $postcode,
        public string $city,
        public string $country,
        public bool $isSupplier,
        public bool $isCustomer,
        public string $vatNumber = '',
        public string $email = '',
    ) {
    }
}
