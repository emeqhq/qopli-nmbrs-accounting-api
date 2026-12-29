<?php

declare(strict_types=1);

namespace Qopli\NmbrsAccountingApi\Xml;

use Qopli\NmbrsAccountingApi\Data\InvoiceResult;
use Qopli\NmbrsAccountingApi\Data\InvoicesResult;
use Qopli\NmbrsAccountingApi\Exceptions\NmbrsAccountingException;
use SensitiveParameter;

/**
 * Leest het antwoord op ProcessSalesInvoices en ProcessPurchaseInvoices: in beide staan de velden die de SDK leest.
 *
 * @internal
 */
final class InvoicesResponse
{
    /**
     * @param  'PurchaseInvoices'|'SalesInvoices'  $kind
     *
     * @throws NmbrsAccountingException
     */
    public static function parse(#[SensitiveParameter] string $body, string $kind): InvoicesResult
    {
        $response = ResponseElement::find($body, "{$kind}ImportResponse", "Process{$kind}");

        return new InvoicesResult(
            totalSucceeded: $response->integer('TotalSucceeded'),
            totalFailed: $response->integer('TotalFailed'),
            totalSkipped: $response->integer('TotalSkipped'),
            invoices: array_map(
                static fn (ResponseElement $invoice): InvoiceResult => new InvoiceResult(
                    succeeded: $invoice->boolean('Succeeded'),
                    processed: $invoice->boolean('Processed'),
                    reference: $invoice->text('Reference'),
                    subject: $invoice->text('Subject'),
                    message: $invoice->text('Message'),
                ),
                $response->all('Invoice'),
            ),
        );
    }
}
