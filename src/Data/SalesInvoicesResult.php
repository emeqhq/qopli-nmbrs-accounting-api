<?php

declare(strict_types=1);

namespace Qopli\NmbrsAccountingApi\Data;

/**
 * Antwoord op ProcessSalesInvoices. Uit het schema van het antwoord volgt dat een geweigerde factuur
 * hier met HTTP 200 in kan staan; dat is nog niet bewezen. Controleer `totalFailed` en `succeeded`.
 */
final readonly class SalesInvoicesResult
{
    /**
     * @param  list<SalesInvoiceResult>  $invoices
     */
    public function __construct(
        public int $totalSucceeded,
        public int $totalFailed,
        public int $totalSkipped,
        public array $invoices,
    ) {
    }
}
