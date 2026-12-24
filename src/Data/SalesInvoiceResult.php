<?php

declare(strict_types=1);

namespace Qopli\NmbrsAccountingApi\Data;

/**
 * Uitkomst van één verkoopfactuur. `message` is leeg als de service niets meldt.
 */
final readonly class SalesInvoiceResult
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
