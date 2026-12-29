<?php

declare(strict_types=1);

namespace Qopli\NmbrsAccountingApi\Data;

use DateTimeImmutable;

/**
 * Boekingsregel, met de verwijzing van het bijbehorende document in `documentReference`. Een creditbedrag is negatief.
 */
final readonly class Transaction
{
    public function __construct(
        public string $id,
        public ?DateTimeImmutable $date,
        public string $description,
        public string $amount,
        public string $currency,
        public string $contactCode,
        public string $contactName,
        public string $glAccountCode,
        public string $documentId,
        public string $documentReference,
        public string $documentType,
        public string $contactId = '',
        public string $documentFolder = '',
    ) {
    }
}
