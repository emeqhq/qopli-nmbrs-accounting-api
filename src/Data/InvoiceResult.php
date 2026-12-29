<?php

declare(strict_types=1);

namespace Qopli\NmbrsAccountingApi\Data;

/**
 * Uitkomst van één verkoop- of inkoopfactuur. `message` is leeg als de service niets meldt.
 */
final readonly class InvoiceResult
{
    public function __construct(
        public bool $succeeded,
        public bool $processed,
        public string $reference,
        public string $subject,
        public string $message,
    ) {
    }
}
