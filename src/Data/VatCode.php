<?php

declare(strict_types=1);

namespace Qopli\NmbrsAccountingApi\Data;

use DateTimeImmutable;

/**
 * Btw-code. De service zegt niet of een code voor verkoop of voor inkoop is.
 */
final readonly class VatCode
{
    public function __construct(
        public int $type,
        public string $description,
        public string $typeDescription,
        public string $percentage,
        public string $country,
        public ?DateTimeImmutable $startDate,
        public ?DateTimeImmutable $endDate,
    ) {
    }
}
