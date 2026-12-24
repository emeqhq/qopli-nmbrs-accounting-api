<?php

declare(strict_types=1);

namespace Qopli\NmbrsAccountingApi\Xml;

use DOMDocument;
use Qopli\NmbrsAccountingApi\Data\PurchaseInvoice;
use Qopli\NmbrsAccountingApi\Exceptions\NmbrsAccountingException;
use SensitiveParameter;

/**
 * Bouwt het `PurchaseInvoices`-document in de volgorde van PurchaseInvoices.xsd.
 */
final class PurchaseInvoicesXml
{
    /**
     * @param  list<PurchaseInvoice>  $invoices
     *
     * @throws NmbrsAccountingException
     */
    public static function build(#[SensitiveParameter] array $invoices): DOMDocument
    {
        $writer = new InvoiceWriter('urn:xmlns:http://www.theyukicompany.com:purchaseinvoices', 'PurchaseInvoices');

        foreach ($invoices as $invoice) {
            $element = $writer->child($writer->root, 'PurchaseInvoice');
            $writer->values($element, [
                'Process'          => $invoice->process ? 'true' : 'false',
                'Reference'        => $invoice->reference,
                'Date'             => $invoice->date->format('Y-m-d'),
                'DueDate'          => $invoice->dueDate?->format('Y-m-d'),
                'InvoiceAmount'    => $invoice->invoiceAmount,
                'InvoiceVATAmount' => $invoice->invoiceVatAmount,
                'Currency'         => $invoice->currency,
                'Subject'          => $invoice->subject,
                'PaymentMethod'    => $invoice->paymentMethod->value,
                'PaymentReference' => $invoice->paymentReference,
                'PaymentID'        => $invoice->paymentId,
                'ProjectCode'      => $invoice->projectCode,
                'Remarks'          => $invoice->remarks,
                'DocumentFileName' => $invoice->document->fileName,
                'DocumentBase64'   => $invoice->document->base64(),
            ]);
            $writer->contact($element, $invoice->contact);
            $lines = $writer->child($element, 'InvoiceLines');

            foreach ($invoice->lines as $line) {
                $writer->values($writer->child($lines, 'InvoiceLine'), [
                    'Description'        => $line->description,
                    'GLAccountCode'      => $line->glAccountCode,
                    'LineAmount'         => $line->lineAmount,
                    'LineVATPercentage'  => $line->vatPercentage,
                    'LineVATType'        => (string) $line->vatType,
                    'LineVATDescription' => $line->vatDescription,
                ]);
            }
        }

        return $writer->document;
    }
}
