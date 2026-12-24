<?php

declare(strict_types=1);

use GuzzleHttp\Exception\ConnectException;
use Qopli\NmbrsAccountingApi\Data\AttachedDocument;
use Qopli\NmbrsAccountingApi\Data\Contact;
use Qopli\NmbrsAccountingApi\Enums\Server;
use Qopli\NmbrsAccountingApi\Exceptions\NmbrsAccountingException;
use Qopli\NmbrsAccountingApi\Http\NmbrsAccountingConnector;
use Qopli\NmbrsAccountingApi\Http\Request\ProcessPurchaseInvoices;
use Qopli\NmbrsAccountingApi\Http\Request\ProcessSalesInvoices;
use Saloon\Exceptions\Request\FatalRequestException;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\PendingRequest;

const DOCUMENT_BYTES = 'fake-document-bytes-that-stay-out-of-every-exception-and-every-dump-of-this-sdk';

function soapFault(string $text): string
{
    return '<soap:Envelope xmlns:soap="http://schemas.xmlsoap.org/soap/envelope/"><soap:Body><soap:Fault>'
        . '<faultcode>soap:Server</faultcode><faultstring>' . htmlspecialchars($text, ENT_XML1) . '</faultstring><detail/>'
        . '</soap:Fault></soap:Body></soap:Envelope>';
}

function timeout(): MockResponse
{
    return MockResponse::make()->throw(fn (PendingRequest $request) => new FatalRequestException(
        new ConnectException('cURL error 28: Operation timed out with ' . $request->body(), $request->createPsrRequest()),
        $request,
    ));
}

function purchaseError(MockResponse $response, ?int $tries = null): NmbrsAccountingException
{
    $connector        = new NmbrsAccountingConnector(Server::Netherlands);
    $connector->tries = $tries;

    try {
        $connector->send(
            new ProcessPurchaseInvoices(SESSION_ID, ADMIN_ID, [purchaseInvoice(['document' => new AttachedDocument('factuur.pdf', DOCUMENT_BYTES)])]),
            new MockClient([$response, $response]),
        );
    } catch (NmbrsAccountingException $e) {
        return $e;
    }

    throw new LogicException('No exception thrown.');
}

/**
 * Elke string die vanaf een waarde bereikbaar is, ook via private properties, `previous` en
 * trace-argumenten. Slaat de mocks over: die bestaan alleen in tests.
 */
function reachableStrings(mixed $root): string
{
    $seen  = [];
    $found = [];
    $queue = [$root];

    while ([] !== $queue) {
        $value = array_pop($queue);

        if (is_string($value)) {
            $found[] = $value;
        } elseif (is_array($value)) {
            array_push($queue, ...array_values($value));
        } elseif ($value instanceof DOMNode) {
            $found[] = $value->textContent;
        } elseif (is_object($value) && ! $value instanceof Closure && 1 !== preg_match('/^(Saloon\\\\Http\\\\Faking|PHPUnit)\\\\/', $value::class) && ! isset($seen[spl_object_id($value)])) {
            $seen[spl_object_id($value)] = $value;
            array_push($queue, ...array_values((array) $value));
        }
    }

    return implode("\n", $found);
}

beforeEach(function (): void {
    ini_set('zend.exception_ignore_args', '0');
});

it('reports a soap fault, whatever the http status', function (int $status): void {
    $exception = purchaseError(MockResponse::make(soapFault('Invalid access key'), $status));

    expect($exception->status)->toBe($status)
        ->and($exception->faultString)->toBe('Invalid access key')
        ->and($exception->getMessage())->toContain('ProcessPurchaseInvoices')->toContain("HTTP {$status}");
})->with([200, 500]);

it('reports an http error without a soap fault', function (int $status, string $body): void {
    $exception = purchaseError(MockResponse::make($body, $status));

    expect($exception->status)->toBe($status)
        ->and($exception->faultString)->toBeNull();
})->with([
    'unavailable' => [503, '<html><br></html>'],
    'redirect'    => [302, ''],
]);

it('names the network error of an unreachable server', function (): void {
    $exception = purchaseError(timeout());

    expect($exception->getMessage())->toContain('cURL-fout 28')
        ->and($exception->status)->toBeNull();
});

it('keeps the session, the body and the document out of every exception', function (MockResponse $response, ?int $tries): void {
    $exception = purchaseError($response, $tries);
    $all       = $exception . reachableStrings($exception);

    foreach ([SESSION_ID, DOCUMENT_BYTES, mb_substr(base64_encode(DOCUMENT_BYTES), 0, 40), 'soap:Envelope', 'NL00TEST'] as $secret) {
        expect(str_contains($all, $secret))->toBeFalse("exception contains {$secret}");
    }
})->with([
    'timeout'                      => [fn () => timeout(), null],
    'fault that repeats the input' => [fn () => MockResponse::make(soapFault('Session ' . SESSION_ID . ' expired, document ' . base64_encode(DOCUMENT_BYTES)), 500), null],
    'http error'                   => [fn () => MockResponse::make('no', 503), null],
    'http error with retries on'   => [fn () => MockResponse::make(SESSION_ID, 503), 2],
]);

it('keeps the session and the document out of a dump of the request', function (): void {
    $request = new ProcessPurchaseInvoices(SESSION_ID, ADMIN_ID, [purchaseInvoice(['document' => new AttachedDocument('factuur.pdf', DOCUMENT_BYTES)])]);
    (new NmbrsAccountingConnector(Server::Netherlands))->send($request, new MockClient([MockResponse::make('<ok/>')]));
    ob_start();
    var_dump($request);
    $all = ob_get_clean() . print_r($request, true) . reachableStrings($request);

    expect($all)->not->toContain(SESSION_ID)->not->toContain(base64_encode(DOCUMENT_BYTES));
});

it('keeps the session and the invoice out of the trace of a refused request', function (): void {
    try {
        new ProcessSalesInvoices(SESSION_ID, ADMIN_ID, [salesInvoice(['subject' => "Geheim onderwerp\x0B"])]);
    } catch (NmbrsAccountingException $e) {
        $trace = array_filter($e->getTrace(), static fn (array $frame): bool => str_starts_with($frame['class'] ?? '', 'Qopli\\'));

        expect($trace)->not->toBe([])
            ->and(reachableStrings($trace))->not->toContain(SESSION_ID)->not->toContain('Geheim onderwerp');

        return;
    }

    throw new LogicException('No exception thrown.');
});

it('keeps contact data, lines and the administration out of the trace of a refused value', function (Closure $make): void {
    $thrown = null;

    try {
        $make();
    } catch (Throwable $thrown) {
    }

    $trace = array_filter($thrown?->getTrace() ?? [], static fn (array $frame): bool => str_starts_with($frame['class'] ?? '', 'Qopli\\'));
    $all   = reachableStrings($trace);

    expect($trace)->not->toBe([]);

    foreach (['Geheim', ADMIN_ID] as $secret) {
        expect(str_contains($all, $secret))->toBeFalse("trace contains {$secret}");
    }
})->with([
    'purchase invoice' => [fn () => purchaseInvoice([
        'reference' => '',
        'contact'   => new Contact(fullName: 'Geheim', countryCode: 'NL', bankAccount: 'Geheim'),
        'lines'     => [purchaseLine(['description' => 'Geheim'])],
    ])],
    'sales invoice' => [fn () => salesInvoice([
        'reference' => '',
        'contact'   => new Contact(code: 'Geheim', fullName: 'Geheim'),
        'lines'     => [salesLine(['description' => 'Geheim'])],
    ])],
    'contact'          => [fn () => new Contact(...['code' => 'Geheim', 'fullName' => 'Geheim', 'city' => 'Geheim', 'zipcode' => 'Geheim', 'addressLine1' => 'Geheim', 'addressLine2' => 'Geheim', 'emailAddress' => 'Geheim', 'cocNumber' => 'Geheim', 'vatNumber' => 'Geheim', 'bankAccount' => 'Geheim', 'bic' => 'Geheim', 'type' => 'Company'])],
    'sales session'    => [fn () => new ProcessSalesInvoices('', ADMIN_ID, [salesInvoice()])],
    'purchase session' => [fn () => new ProcessPurchaseInvoices('', ADMIN_ID, [purchaseInvoice()])],
]);

it('returns the raw purchase response', function (): void {
    $response = (new NmbrsAccountingConnector(Server::Netherlands))->send(
        new ProcessPurchaseInvoices(SESSION_ID, ADMIN_ID, [purchaseInvoice()]),
        new MockClient([MockResponse::make('<raw/>')]),
    );

    expect($response->body())->toBe('<raw/>');
});
