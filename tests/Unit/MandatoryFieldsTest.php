<?php

declare(strict_types=1);

use Qopli\NmbrsAccountingApi\Data\AttachedDocument;
use Qopli\NmbrsAccountingApi\Data\Contact;
use Qopli\NmbrsAccountingApi\Enums\PurchasePaymentMethod;
use Qopli\NmbrsAccountingApi\Exceptions\NmbrsAccountingException;

it('names the missing field of a sales invoice', function (Closure $make, string $field): void {
    expect($make)->toThrow(NmbrsAccountingException::class, "{$field} is verplicht");
})->with([
    'no lines'                    => [fn () => salesInvoice(['lines' => []]), 'InvoiceLines'],
    'processed without date'      => [fn () => salesInvoice(['date' => null]), 'Date'],
    'processed without reference' => [fn () => salesInvoice(['reference' => ' ']), 'Reference'],
    'new contact without country' => [fn () => salesInvoice(['contact' => new Contact(fullName: 'Voorbeeld BV')]), 'CountryCode'],
    'blank code without country'  => [fn () => salesInvoice(['contact' => new Contact(code: ' ', fullName: 'Voorbeeld BV')]), 'CountryCode'],
    'no code and no name'         => [fn () => salesInvoice(['contact' => new Contact(countryCode: 'NL')]), 'Contact/ContactCode of Contact/FullName'],
    'blank code and blank name'   => [fn () => salesInvoice(['contact' => new Contact(code: ' ', fullName: ' ', countryCode: 'NL')]), 'Contact/ContactCode of Contact/FullName'],
    'line without product'        => [fn () => salesLine(['productDescription' => '']), 'Description'],
    'document without name'       => [fn () => new AttachedDocument('', 'pdf'), 'DocumentFileName'],
    'document without contents'   => [fn () => new AttachedDocument('factuur.pdf', ''), 'DocumentBase64'],
]);

it('accepts an unprocessed sales invoice for a known contact without date and number', function (): void {
    $invoice = salesInvoice(['process' => false, 'date' => null, 'reference' => null, 'contact' => new Contact(code: 'D-100')]);

    expect($invoice->process)->toBeFalse();
});

it('names the missing or refused field of a purchase invoice', function (Closure $make, string $message): void {
    expect($make)->toThrow(NmbrsAccountingException::class, $message);
})->with([
    'reference'           => [fn () => purchaseInvoice(['reference' => '']), 'Reference is verplicht'],
    'no lines'            => [fn () => purchaseInvoice(['lines' => []]), 'InvoiceLines is verplicht'],
    'full name'           => [fn () => purchaseInvoice(['contact' => new Contact(code: 'C-1', countryCode: 'NL', bankAccount: 'X')]), 'FullName is verplicht'],
    'country'             => [fn () => purchaseInvoice(['contact' => new Contact(fullName: 'Leverancier BV', bankAccount: 'X')]), 'CountryCode is verplicht'],
    'bank account'        => [fn () => purchaseInvoice(['contact' => new Contact(fullName: 'Leverancier BV', countryCode: 'NL')]), 'BankAccount is verplicht'],
    'vat description'     => [fn () => purchaseLine(['vatDescription' => '']), 'LineVATDescription is verplicht'],
    'short file name'     => [fn () => purchaseInvoice(['document' => new AttachedDocument('é.md', 'x')]), 'DocumentFileName'],
    'invoice amount'      => [fn () => purchaseInvoice(['invoiceAmount' => '']), 'InvoiceAmount'],
    'invoice vat amount'  => [fn () => purchaseInvoice(['invoiceVatAmount' => '21.001']), 'InvoiceVATAmount'],
    'line amount'         => [fn () => purchaseLine(['lineAmount' => '100,00']), 'LineAmount'],
    'line vat percentage' => [fn () => purchaseLine(['vatPercentage' => '21%']), 'LineVATPercentage'],
]);

it('accepts a purchase invoice without bank account when it is not paid by transfer', function (): void {
    $invoice = purchaseInvoice([
        'paymentMethod' => PurchasePaymentMethod::Cash,
        'contact'       => new Contact(fullName: 'Leverancier BV', countryCode: 'NL'),
    ]);

    expect($invoice->contact->bankAccount)->toBeNull();
});
