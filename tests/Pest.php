<?php

declare(strict_types=1);

use Qopli\NmbrsAccountingApi\Data\AttachedDocument;
use Qopli\NmbrsAccountingApi\Data\Contact;
use Qopli\NmbrsAccountingApi\Data\PurchaseInvoice;
use Qopli\NmbrsAccountingApi\Data\PurchaseInvoiceLine;
use Qopli\NmbrsAccountingApi\Data\SalesInvoice;
use Qopli\NmbrsAccountingApi\Data\SalesInvoiceLine;
use Qopli\NmbrsAccountingApi\Enums\Server;
use Qopli\NmbrsAccountingApi\Http\NmbrsAccountingConnector;
use Qopli\NmbrsAccountingApi\Http\Request\ProcessPurchaseInvoices;
use Qopli\NmbrsAccountingApi\Http\Request\ProcessSalesInvoices;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Response;

const SALES_NS    = 'urn:xmlns:http://www.theyukicompany.com:salesinvoices';
const PURCHASE_NS = 'urn:xmlns:http://www.theyukicompany.com:purchaseinvoices';
const SESSION_ID  = 'fake-session-3f2a';
const ADMIN_ID    = '11111111-1111-4111-8111-111111111111';

/**
 * @return list<string>
 */
function schemaErrors(DOMDocument $document, string $schema): array
{
    $path = __DIR__ . "/Fixtures/{$schema}";

    if ( ! is_file($path)) {
        throw new RuntimeException("Schema {$schema} ontbreekt. Haal het op met: composer schemas");
    }

    $parsed = new DOMDocument();
    $parsed->loadXML((string) $document->saveXML());

    $previous = libxml_use_internal_errors(true);
    libxml_clear_errors();
    $parsed->schemaValidate($path);
    $errors = array_map(static fn (LibXMLError $error): string => $error->message, libxml_get_errors());
    libxml_clear_errors();
    libxml_use_internal_errors($previous);

    return $errors;
}

function xmlValue(DOMDocument $document, string $path): string
{
    $steps = array_map(static fn (string $name): string => "*[local-name()='{$name}']", explode('/', $path));

    return (new DOMXPath($document))->evaluate('string(//' . implode('/', $steps) . ')');
}

/**
 * @param  array<string, mixed>  $overrides
 */
function salesLine(array $overrides = []): SalesInvoiceLine
{
    return new SalesInvoiceLine(...[
        'productDescription' => 'Adviesuren',
        'quantity'           => '1.5',
        'salesPrice'         => '100.00',
        'vatPercentage'      => '21',
        'vatType'            => 1,
        ...$overrides,
    ]);
}

/**
 * @param  array<string, mixed>  $overrides
 */
function salesInvoice(array $overrides = []): SalesInvoice
{
    return new SalesInvoice(...[
        'contact'   => new Contact(code: 'D-100', fullName: 'Voorbeeld BV', countryCode: 'NL'),
        'lines'     => [salesLine()],
        'reference' => 'VF-0001',
        'date'      => new DateTimeImmutable('2026-01-15'),
        'process'   => true,
        ...$overrides,
    ]);
}

/**
 * @param  array<string, mixed>  $overrides
 */
function purchaseLine(array $overrides = []): PurchaseInvoiceLine
{
    return new PurchaseInvoiceLine(...[
        'lineAmount'     => '100.00',
        'vatType'        => 1,
        'vatDescription' => 'BTW hoog',
        ...$overrides,
    ]);
}

/**
 * @param  array<string, mixed>  $overrides
 */
function purchaseInvoice(array $overrides = []): PurchaseInvoice
{
    return new PurchaseInvoice(...[
        'reference'        => 'INK-2026-7',
        'date'             => new DateTimeImmutable('2026-01-15'),
        'invoiceAmount'    => '121.00',
        'invoiceVatAmount' => '21.00',
        'contact'          => new Contact(fullName: 'Leverancier BV', countryCode: 'NL', bankAccount: 'NL00TEST0000000000'),
        'lines'            => [purchaseLine()],
        'document'         => new AttachedDocument('factuur.pdf', '%PDF-1.7 fake-document'),
        ...$overrides,
    ]);
}

function salesResponse(): string
{
    return (string) file_get_contents(__DIR__ . '/Fixtures/ProcessSalesInvoicesResponse.xml');
}

function sendSales(MockResponse $response): Response
{
    return (new NmbrsAccountingConnector(Server::Netherlands))->send(
        new ProcessSalesInvoices(SESSION_ID, ADMIN_ID, [salesInvoice()]),
        new MockClient([$response]),
    );
}

function purchaseResponse(): string
{
    return (string) file_get_contents(__DIR__ . '/Fixtures/ProcessPurchaseInvoicesResponse.xml');
}

function sendPurchase(MockResponse $response): Response
{
    return (new NmbrsAccountingConnector(Server::Netherlands))->send(
        new ProcessPurchaseInvoices(SESSION_ID, ADMIN_ID, [purchaseInvoice()]),
        new MockClient([$response]),
    );
}
