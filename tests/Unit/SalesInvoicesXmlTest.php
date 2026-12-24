<?php

declare(strict_types=1);

use Qopli\NmbrsAccountingApi\Data\AttachedDocument;
use Qopli\NmbrsAccountingApi\Data\Contact;
use Qopli\NmbrsAccountingApi\Enums\ContactType;
use Qopli\NmbrsAccountingApi\Xml\SalesInvoicesXml;

it('builds a sales invoice that the official schema accepts', function (): void {
    $document = SalesInvoicesXml::build([salesInvoice([
        'subject'       => 'Advies januari',
        'dueDate'       => new DateTimeImmutable('2026-02-14'),
        'currency'      => 'EUR',
        'paymentMethod' => 'ElectronicTransfer',
        'paymentId'     => 'VF-0001',
        'projectCode'   => 'P-7',
        'remarks'       => 'Interne notitie',
        'contact'       => new Contact(
            code: 'D-100',
            fullName: 'Voorbeeld BV',
            countryCode: 'NL',
            city: 'Utrecht',
            zipcode: '3511 AA',
            addressLine1: 'Voorbeeldstraat 1',
            addressLine2: '2e etage',
            emailAddress: 'factuur@example.test',
            cocNumber: '12345678',
            vatNumber: 'NL000000000B00',
            type: ContactType::Company,
            bankAccount: 'NL00TEST0000000000',
            bic: 'TESTNL2A',
        ),
        'lines' => [salesLine([
            'vatIncluded'    => false,
            'vatDescription' => 'BTW hoog',
            'glAccountCode'  => '80000',
            'description'    => 'Advies week 2',
            'remarks'        => 'Regelnotitie',
            'lineAmount'     => '150.00',
            'lineVatAmount'  => '31.50',
        ])],
    ])]);

    expect(schemaErrors($document, 'SalesInvoices.xsd'))->toBe([])
        ->and($document->saveXML())->toContain('xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"')
        ->and(xmlValue($document, 'SalesInvoice/Reference'))->toBe('VF-0001')
        ->and(xmlValue($document, 'SalesInvoice/Subject'))->toBe('Advies januari')
        ->and(xmlValue($document, 'SalesInvoice/PaymentMethod'))->toBe('ElectronicTransfer')
        ->and(xmlValue($document, 'SalesInvoice/PaymentID'))->toBe('VF-0001')
        ->and(xmlValue($document, 'SalesInvoice/Process'))->toBe('true')
        ->and(xmlValue($document, 'SalesInvoice/Date'))->toBe('2026-01-15')
        ->and(xmlValue($document, 'SalesInvoice/DueDate'))->toBe('2026-02-14')
        ->and(xmlValue($document, 'SalesInvoice/Currency'))->toBe('EUR')
        ->and(xmlValue($document, 'SalesInvoice/ProjectCode'))->toBe('P-7')
        ->and(xmlValue($document, 'SalesInvoice/Remarks'))->toBe('Interne notitie')
        ->and(xmlValue($document, 'Contact/ContactCode'))->toBe('D-100')
        ->and(xmlValue($document, 'Contact/FullName'))->toBe('Voorbeeld BV')
        ->and(xmlValue($document, 'Contact/CountryCode'))->toBe('NL')
        ->and(xmlValue($document, 'Contact/City'))->toBe('Utrecht')
        ->and(xmlValue($document, 'Contact/Zipcode'))->toBe('3511 AA')
        ->and(xmlValue($document, 'Contact/AddressLine_1'))->toBe('Voorbeeldstraat 1')
        ->and(xmlValue($document, 'Contact/AddressLine_2'))->toBe('2e etage')
        ->and(xmlValue($document, 'Contact/EmailAddress'))->toBe('factuur@example.test')
        ->and(xmlValue($document, 'Contact/CoCNumber'))->toBe('12345678')
        ->and(xmlValue($document, 'Contact/VATNumber'))->toBe('NL000000000B00')
        ->and(xmlValue($document, 'Contact/ContactType'))->toBe('Company')
        ->and(xmlValue($document, 'Contact/BankAccount'))->toBe('NL00TEST0000000000')
        ->and(xmlValue($document, 'Contact/BIC'))->toBe('TESTNL2A')
        ->and(xmlValue($document, 'InvoiceLine/Description'))->toBe('Advies week 2')
        ->and(xmlValue($document, 'InvoiceLine/Remarks'))->toBe('Regelnotitie')
        ->and(xmlValue($document, 'InvoiceLine/ProductQuantity'))->toBe('1.5')
        ->and(xmlValue($document, 'InvoiceLine/LineAmount'))->toBe('150.00')
        ->and(xmlValue($document, 'InvoiceLine/LineVATAmount'))->toBe('31.50')
        ->and(xmlValue($document, 'Product/Description'))->toBe('Adviesuren')
        ->and(xmlValue($document, 'Product/SalesPrice'))->toBe('100.00')
        ->and(xmlValue($document, 'Product/VATPercentage'))->toBe('21')
        ->and(xmlValue($document, 'Product/VATIncluded'))->toBe('false')
        ->and(xmlValue($document, 'Product/VATType'))->toBe('1')
        ->and(xmlValue($document, 'Product/VATDescription'))->toBe('BTW hoog')
        ->and(xmlValue($document, 'Product/GLAccountCode'))->toBe('80000');
});

it('attaches a pdf to a sales invoice', function (): void {
    $document = SalesInvoicesXml::build([salesInvoice([
        'document' => new AttachedDocument('VF-0001.pdf', "%PDF-1.7\x00\xFF"),
    ])]);

    expect(schemaErrors($document, 'SalesInvoices.xsd'))->toBe([])
        ->and(xmlValue($document, 'SalesInvoice/DocumentFileName'))->toBe('VF-0001.pdf')
        ->and(base64_decode(xmlValue($document, 'SalesInvoice/DocumentBase64'), true))->toBe("%PDF-1.7\x00\xFF");
});

it('builds a reverse charged and a negative sales invoice that the official schema accepts', function (array $line, string $path, string $expected): void {
    $document = SalesInvoicesXml::build([salesInvoice(['lines' => [salesLine($line)]])]);

    expect(schemaErrors($document, 'SalesInvoices.xsd'))->toBe([])
        ->and(xmlValue($document, $path))->toBe($expected);
})->with([
    'reverse charge' => [['vatPercentage' => '0', 'vatType' => 17], 'Product/VATType', '17'],
    'negative price' => [['quantity' => '1', 'salesPrice' => '-68.15'], 'Product/SalesPrice', '-68.15'],
]);
