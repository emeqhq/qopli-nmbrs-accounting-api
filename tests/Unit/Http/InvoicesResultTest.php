<?php

declare(strict_types=1);

use Qopli\NmbrsAccountingApi\Data\InvoiceResult;
use Qopli\NmbrsAccountingApi\Exceptions\NmbrsAccountingException;
use Saloon\Http\Faking\MockResponse;

it('reads the documented response', function (Closure $variant): void {
    $result = sendSales(MockResponse::make($variant(salesResponse())))->dto();

    expect([$result->totalSucceeded, $result->totalFailed, $result->totalSkipped])->toBe([1, 0, 0])
        ->and($result->invoices)->toEqual([new InvoiceResult(true, true, 'VF-0001', 'Testfactuur - 1', '')]);
})->with([
    'elements without a namespace, as in the soap example'    => [fn (string $xml): string => $xml],
    'elements in the response namespace, as in the older one' => [fn (string $xml): string => str_replace(' xmlns=""', '', $xml)],
]);

it('reads the documented response to purchase invoices', function (): void {
    $result = sendPurchase(MockResponse::make(purchaseResponse()))->dto();

    expect([$result->totalSucceeded, $result->totalFailed, $result->totalSkipped])->toBe([1, 0, 0])
        ->and($result->invoices)->toEqual([new InvoiceResult(true, true, '200052', '200052', '')]);
});

it('refuses a sales response to purchase invoices', function (): void {
    $response = sendPurchase(MockResponse::make(salesResponse()));

    expect(fn () => $response->dto())->toThrow(NmbrsAccountingException::class, 'ProcessPurchaseInvoices: geen PurchaseInvoicesImportResponse');
});

it('shows a failed invoice next to a booked one in an http 200', function (): void {
    $failed = '<Invoice xmlns=""><Succeeded>false</Succeeded><Processed>false</Processed><EmailSent>false</EmailSent>'
        . '<Reference>VF-0002</Reference><Subject>Testfactuur - 2</Subject><Message>Onbekende btw-code &amp; percentage</Message></Invoice>';
    $xml = str_replace(
        ['<TotalFailed xmlns="">0', '<TotalSkipped xmlns="">0', '</SalesInvoicesImportResponse>'],
        ['<TotalFailed xmlns="">1', '<TotalSkipped xmlns="">2', "{$failed}</SalesInvoicesImportResponse>"],
        salesResponse(),
    );
    $result = sendSales(MockResponse::make($xml))->dto();

    expect([$result->totalSucceeded, $result->totalFailed, $result->totalSkipped])->toBe([1, 1, 2])
        ->and($result->invoices[0]->succeeded)->toBeTrue()
        ->and($result->invoices[1])->toEqual(new InvoiceResult(false, false, 'VF-0002', 'Testfactuur - 2', 'Onbekende btw-code & percentage'));
});

it('keeps the totals of a response without invoices', function (): void {
    $xml    = (string) preg_replace('#<Invoice[ >].*</Invoice>#s', '', salesResponse());
    $result = sendSales(MockResponse::make($xml))->dto();

    expect($xml)->not->toContain('<Invoice')
        ->and($result->totalSucceeded)->toBe(1)
        ->and($result->invoices)->toBe([]);
});

it('refuses a response it cannot read', function (string $body): void {
    $response = sendSales(MockResponse::make($body));

    expect(fn () => $response->dto())->toThrow(NmbrsAccountingException::class, 'onverwacht antwoord');
})->with([
    'empty'                => [''],
    'html'                 => ['<html><body><br>Onderhoud</body></html>'],
    'no result'            => ['<Envelope/>'],
    'unreadable total'     => [fn (): string => str_replace('<TotalFailed xmlns="">0', '<TotalFailed xmlns="">', salesResponse())],
    'unreadable succeeded' => [fn (): string => str_replace('<Succeeded>true', '<Succeeded>misschien', salesResponse())],
]);
