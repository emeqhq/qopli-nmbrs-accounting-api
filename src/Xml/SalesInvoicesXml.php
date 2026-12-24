<?php

declare(strict_types=1);

namespace Qopli\NmbrsAccountingApi\Xml;

use DOMDocument;
use Qopli\NmbrsAccountingApi\Data\SalesInvoice;
use Qopli\NmbrsAccountingApi\Exceptions\NmbrsAccountingException;
use SensitiveParameter;

/**
 * Bouwt het `SalesInvoices`-document in de volgorde van SalesInvoices.xsd.
 */
final class SalesInvoicesXml
{
    /**
     * @param  list<SalesInvoice>  $invoices
     *
     * @throws NmbrsAccountingException
     */
    public static function build(#[SensitiveParameter] array $invoices): DOMDocument
    {
        $writer = new InvoiceWriter('urn:xmlns:http://www.theyukicompany.com:salesinvoices', 'SalesInvoices');

        foreach ($invoices as $invoice) {
            $element = $writer->child($writer->root, 'SalesInvoice');
            $writer->values($element, [
                'Reference'        => $invoice->reference,
                'Subject'          => $invoice->subject,
                'PaymentMethod'    => $invoice->paymentMethod,
                'PaymentID'        => $invoice->paymentId,
                'Process'          => $invoice->process ? 'true' : 'false',
                'Date'             => $invoice->date?->format('Y-m-d'),
                'DueDate'          => $invoice->dueDate?->format('Y-m-d'),
                'Currency'         => $invoice->currency,
                'ProjectCode'      => $invoice->projectCode,
                'Remarks'          => $invoice->remarks,
                'DocumentFileName' => $invoice->document?->fileName,
                'DocumentBase64'   => $invoice->document?->base64(),
            ]);
            $writer->contact($element, $invoice->contact);
            $lines = $writer->child($element, 'InvoiceLines');

            foreach ($invoice->lines as $line) {
                $lineElement = $writer->child($lines, 'InvoiceLine');
                $writer->values($lineElement, [
                    'Description'     => $line->description,
                    'Remarks'         => $line->remarks,
                    'ProductQuantity' => $line->quantity,
                    'LineAmount'      => $line->lineAmount,
                    'LineVATAmount'   => $line->lineVatAmount,
                ]);
                $writer->values($writer->child($lineElement, 'Product'), [
                    'Description'    => $line->productDescription,
                    'SalesPrice'     => $line->salesPrice,
                    'VATPercentage'  => $line->vatPercentage,
                    'VATIncluded'    => $line->vatIncluded ? 'true' : 'false',
                    'VATType'        => (string) $line->vatType,
                    'VATDescription' => $line->vatDescription,
                    'GLAccountCode'  => $line->glAccountCode,
                ]);
            }
        }

        return $writer->document;
    }
}
