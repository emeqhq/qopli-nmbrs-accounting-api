<?php

declare(strict_types=1);

namespace Qopli\NmbrsAccountingApi\Data;

use DateTimeImmutable;

/**
 * Administratie waar de sleutel bij mag. Een veld dat de service weglaat is een lege string.
 */
final readonly class Administration
{
    public function __construct(
        public string $id,
        public string $name,
        public string $domainId,
        public bool $active,
        public string $cocNumber,
        public string $vatNumber,
        public ?DateTimeImmutable $startDate = null,
    ) {
    }
}
