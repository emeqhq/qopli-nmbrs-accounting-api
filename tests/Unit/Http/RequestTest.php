<?php

declare(strict_types=1);

use Qopli\NmbrsAccountingApi\Enums\Server;
use Qopli\NmbrsAccountingApi\Exceptions\NmbrsAccountingException;
use Qopli\NmbrsAccountingApi\Http\NmbrsAccountingConnector;
use Qopli\NmbrsAccountingApi\Http\Request\ProcessPurchaseInvoices;
use Qopli\NmbrsAccountingApi\Http\Request\ProcessSalesInvoices;
use Qopli\NmbrsAccountingApi\Http\Request\SoapRequest;

/**
 * @return list<string>
 */
function childNames(DOMElement $element): array
{
    return array_map(
        static fn (DOMElement $child): string => "{{$child->namespaceURI}}{$child->localName}",
        array_values(array_filter(iterator_to_array($element->childNodes), static fn (DOMNode $node): bool => $node instanceof DOMElement)),
    );
}

it('sends the envelope of the wsdl to the chosen server', function (Closure $make, string $service, string $operation, string $invoiceNamespace, string $rootName, string $schema): void {
    $request = $make();
    $dutch   = (new NmbrsAccountingConnector(Server::Netherlands))->createPendingRequest($request);
    $belgian = (new NmbrsAccountingConnector(Server::Belgium))->createPendingRequest($request);

    expect($dutch->getUrl())->toBe("https://api.yukiworks.nl/ws/{$service}.asmx")
        ->and($belgian->getUrl())->toBe("https://api.yukiworks.be/ws/{$service}.asmx")
        ->and((string) $belgian->body())->toBe((string) $dutch->body())
        ->and($dutch->getMethod()->value)->toBe('POST')
        ->and($dutch->headers()->get('Content-Type'))->toBe('text/xml; charset=utf-8')
        ->and($dutch->headers()->get('SOAPAction'))->toBe("\"http://www.theyukicompany.com/{$operation}\"");

    $document = new DOMDocument();
    $service  = '{http://www.theyukicompany.com/}';

    expect($document->loadXML((string) $dutch->body()))->toBeTrue();

    $envelope = $document->documentElement;
    $body     = $envelope->firstElementChild;
    $call     = $body->firstElementChild;
    $xmlDoc   = $call->lastElementChild;
    $soap     = 'http://schemas.xmlsoap.org/soap/envelope/';

    expect([$envelope->namespaceURI, $envelope->localName])->toBe([$soap, 'Envelope'])
        ->and(childNames($envelope))->toBe(["{{$soap}}Body"])
        ->and(childNames($body))->toBe([$service . $operation])
        ->and(childNames($call))->toBe(["{$service}sessionId", "{$service}administrationId", "{$service}xmlDoc"])
        ->and($call->firstElementChild->textContent)->toBe(SESSION_ID)
        ->and($call->firstElementChild->nextElementSibling->textContent)->toBe(ADMIN_ID)
        ->and(childNames($xmlDoc))->toBe(["{{$invoiceNamespace}}{$rootName}"])
        ->and($document->saveXML($xmlDoc))->toContain('xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"');

    $invoices = new DOMDocument();
    $invoices->appendChild($invoices->importNode($xmlDoc->firstElementChild, true));

    expect(schemaErrors($invoices, $schema))->toBe([]);
})->with([
    'sales' => [
        fn (): SoapRequest => new ProcessSalesInvoices(SESSION_ID, ADMIN_ID, [salesInvoice(), salesInvoice(['reference' => 'VF-0002'])]),
        'Sales', 'ProcessSalesInvoices', SALES_NS, 'SalesInvoices', 'SalesInvoices.xsd',
    ],
    'purchase' => [
        fn (): SoapRequest => new ProcessPurchaseInvoices(SESSION_ID, ADMIN_ID, [purchaseInvoice()]),
        'Purchase', 'ProcessPurchaseInvoices', PURCHASE_NS, 'PurchaseInvoices', 'PurchaseInvoices.xsd',
    ],
]);

it('refuses a request without session, administration or invoices', function (Closure $make, string $field): void {
    expect($make)->toThrow(NmbrsAccountingException::class, "{$field} is verplicht");
})->with([
    'session'           => [fn () => new ProcessSalesInvoices('', ADMIN_ID, [salesInvoice()]), 'sessionId'],
    'administration'    => [fn () => new ProcessSalesInvoices(SESSION_ID, '', [salesInvoice()]), 'administrationId'],
    'sales invoices'    => [fn () => new ProcessSalesInvoices(SESSION_ID, ADMIN_ID, []), 'SalesInvoice'],
    'purchase invoices' => [fn () => new ProcessPurchaseInvoices(SESSION_ID, ADMIN_ID, []), 'PurchaseInvoice'],
]);
