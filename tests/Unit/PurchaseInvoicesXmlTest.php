<?php

declare(strict_types=1);

use Qopli\NmbrsAccountingApi\Enums\PurchasePaymentMethod;
use Qopli\NmbrsAccountingApi\Xml\PurchaseInvoicesXml;

it('builds a purchase invoice that the official schema accepts', function (): void {
    $document = PurchaseInvoicesXml::build([purchaseInvoice([
        'process'          => true,
        'dueDate'          => new DateTimeImmutable('2026-02-14'),
        'currency'         => 'EUR',
        'subject'          => 'Kantoorartikelen',
        'paymentMethod'    => PurchasePaymentMethod::DirectCollection,
        'paymentReference' => 'Factuur INK-2026-7',
        'paymentId'        => '0000000000000000',
        'projectCode'      => 'P-7',
        'remarks'          => 'Interne notitie',
        'lines'            => [purchaseLine(['description' => 'Papier', 'glAccountCode' => '45000', 'vatPercentage' => '21'])],
    ])]);

    expect(schemaErrors($document, 'PurchaseInvoices.xsd'))->toBe([])
        ->and($document->saveXML())->toContain('xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"')
        ->and(xmlValue($document, 'PurchaseInvoice/Process'))->toBe('true')
        ->and(xmlValue($document, 'PurchaseInvoice/Reference'))->toBe('INK-2026-7')
        ->and(xmlValue($document, 'PurchaseInvoice/Date'))->toBe('2026-01-15')
        ->and(xmlValue($document, 'PurchaseInvoice/DueDate'))->toBe('2026-02-14')
        ->and(xmlValue($document, 'PurchaseInvoice/InvoiceAmount'))->toBe('121.00')
        ->and(xmlValue($document, 'PurchaseInvoice/InvoiceVATAmount'))->toBe('21.00')
        ->and(xmlValue($document, 'PurchaseInvoice/Currency'))->toBe('EUR')
        ->and(xmlValue($document, 'PurchaseInvoice/Subject'))->toBe('Kantoorartikelen')
        ->and(xmlValue($document, 'PurchaseInvoice/PaymentMethod'))->toBe('DirectCollection')
        ->and(xmlValue($document, 'PurchaseInvoice/PaymentReference'))->toBe('Factuur INK-2026-7')
        ->and(xmlValue($document, 'PurchaseInvoice/PaymentID'))->toBe('0000000000000000')
        ->and(xmlValue($document, 'PurchaseInvoice/ProjectCode'))->toBe('P-7')
        ->and(xmlValue($document, 'PurchaseInvoice/Remarks'))->toBe('Interne notitie')
        ->and(xmlValue($document, 'PurchaseInvoice/DocumentFileName'))->toBe('factuur.pdf')
        ->and(base64_decode(xmlValue($document, 'PurchaseInvoice/DocumentBase64'), true))->toBe('%PDF-1.7 fake-document')
        ->and(xmlValue($document, 'Contact/FullName'))->toBe('Leverancier BV')
        ->and(xmlValue($document, 'InvoiceLine/Description'))->toBe('Papier')
        ->and(xmlValue($document, 'InvoiceLine/GLAccountCode'))->toBe('45000')
        ->and(xmlValue($document, 'InvoiceLine/LineAmount'))->toBe('100.00')
        ->and(xmlValue($document, 'InvoiceLine/LineVATPercentage'))->toBe('21')
        ->and(xmlValue($document, 'InvoiceLine/LineVATType'))->toBe('1')
        ->and(xmlValue($document, 'InvoiceLine/LineVATDescription'))->toBe('BTW hoog');
});

it('builds a purchase invoice with several vat rates that the official schema accepts', function (): void {
    $document = PurchaseInvoicesXml::build([purchaseInvoice([
        'invoiceAmount'    => '230.00',
        'invoiceVatAmount' => '30.00',
        'lines'            => [
            purchaseLine(['vatPercentage' => '21']),
            purchaseLine(['vatPercentage' => '9', 'vatType' => 2, 'vatDescription' => 'BTW laag']),
        ],
    ])]);

    $rates = array_map(
        static fn (DOMElement $element): string => $element->textContent,
        iterator_to_array($document->getElementsByTagName('LineVATPercentage')),
    );

    expect(schemaErrors($document, 'PurchaseInvoices.xsd'))->toBe([])
        ->and($rates)->toBe(['21', '9']);
});

it('leaves out the vat description that type 18 does not accept', function (): void {
    $document = PurchaseInvoicesXml::build([purchaseInvoice(['lines' => [
        purchaseLine(['vatPercentage' => '0', 'vatType' => 18, 'vatDescription' => null]),
    ]])]);

    expect(schemaErrors($document, 'PurchaseInvoices.xsd'))->toBe([])
        ->and($document->getElementsByTagName('LineVATType')->item(0)?->textContent)->toBe('18')
        ->and($document->getElementsByTagName('LineVATDescription')->length)->toBe(0);
});
