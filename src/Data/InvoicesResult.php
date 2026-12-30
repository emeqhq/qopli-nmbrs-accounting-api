<?php

declare(strict_types=1);

namespace Qopli\NmbrsAccountingApi\Data;

/**
 * Antwoord op ProcessSalesInvoices en ProcessPurchaseInvoices. Een geweigerde factuur staat hier met HTTP 200 in.
 * Controleer `totalFailed` en `succeeded`.
 */
final readonly class InvoicesResult
{
    /**
     * @param  list<InvoiceResult>  $invoices
     */
    public function __construct(
        public int $totalSucceeded,
        public int $totalFailed,
        public int $totalSkipped,
        public array $invoices,
    ) {
    }
}
