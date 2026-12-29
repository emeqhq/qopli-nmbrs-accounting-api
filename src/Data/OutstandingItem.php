<?php

declare(strict_types=1);

namespace Qopli\NmbrsAccountingApi\Data;

use DateTimeImmutable;

/**
 * Openstaande post. Een bedrag bij crediteuren is positief als er nog betaald moet worden.
 */
final readonly class OutstandingItem
{
    public function __construct(
        public string $id,
        public ?DateTimeImmutable $date,
        public string $description,
        public string $contactId,
        public string $contactName,
        public string $openAmount,
        public string $originalAmount,
        public string $reference,
        public ?DateTimeImmutable $dueDate,
        public string $documentId,
    ) {
    }
}
