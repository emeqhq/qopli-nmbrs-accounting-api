<?php

declare(strict_types=1);

namespace Qopli\NmbrsAccountingApi\Xml;

use Qopli\NmbrsAccountingApi\Data\SalesInvoiceResult;
use Qopli\NmbrsAccountingApi\Data\SalesInvoicesResult;
use Qopli\NmbrsAccountingApi\Exceptions\NmbrsAccountingException;
use SensitiveParameter;

/**
 * Leest het antwoord op ProcessSalesInvoices.
 */
final class SalesInvoicesResponse
{
    /**
     * @throws NmbrsAccountingException
     */
    public static function parse(#[SensitiveParameter] string $body): SalesInvoicesResult
    {
        $response = ResponseElement::find($body, 'SalesInvoicesImportResponse', 'ProcessSalesInvoices');

        return new SalesInvoicesResult(
            totalSucceeded: $response->integer('TotalSucceeded'),
            totalFailed: $response->integer('TotalFailed'),
            totalSkipped: $response->integer('TotalSkipped'),
            invoices: array_map(
                static fn (ResponseElement $invoice): SalesInvoiceResult => new SalesInvoiceResult(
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
