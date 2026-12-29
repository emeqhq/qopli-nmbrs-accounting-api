<?php

declare(strict_types=1);

use Qopli\NmbrsAccountingApi\Data\Administration;
use Qopli\NmbrsAccountingApi\Data\ContactRecord;
use Qopli\NmbrsAccountingApi\Data\GlAccount;
use Qopli\NmbrsAccountingApi\Data\OutstandingItem;
use Qopli\NmbrsAccountingApi\Data\Transaction;
use Qopli\NmbrsAccountingApi\Data\VatCode;
use Qopli\NmbrsAccountingApi\Enums\ContactRole;
use Qopli\NmbrsAccountingApi\Enums\ContactSearchOption;
use Qopli\NmbrsAccountingApi\Enums\Server;
use Qopli\NmbrsAccountingApi\Exceptions\NmbrsAccountingException;
use Qopli\NmbrsAccountingApi\Http\NmbrsAccountingConnector;
use Qopli\NmbrsAccountingApi\Http\Request\ActiveVATCodesList;
use Qopli\NmbrsAccountingApi\Http\Request\Administrations;
use Qopli\NmbrsAccountingApi\Http\Request\Authenticate;
use Qopli\NmbrsAccountingApi\Http\Request\AuthenticateClient;
use Qopli\NmbrsAccountingApi\Http\Request\GetGLAccountScheme;
use Qopli\NmbrsAccountingApi\Http\Request\GetSuppliersAndCustomers;
use Qopli\NmbrsAccountingApi\Http\Request\GetTransactionDetails;
use Qopli\NmbrsAccountingApi\Http\Request\OutstandingCreditorItems;
use Qopli\NmbrsAccountingApi\Http\Request\OutstandingDebtorItems;
use Qopli\NmbrsAccountingApi\Http\Request\SetLanguage;
use Qopli\NmbrsAccountingApi\Http\Request\SoapRequest;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

const ACCESS_KEY    = 'fake-access-key-77b1';
const CLIENT_ID     = 'fake-client-id-90c4';
const CLIENT_SECRET = 'fake-client-secret-5de2';
const DOMAIN_ID     = '22222222-2222-4222-8222-222222222222';

function soapBody(string $content): string
{
    return '<soap:Envelope xmlns:soap="http://schemas.xmlsoap.org/soap/envelope/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"><soap:Body>' . $content . '</soap:Body></soap:Envelope>';
}

function listResponse(string $operation, string $items): string
{
    return soapBody("<{$operation}Response xmlns=\"http://www.theyukicompany.com/\"><{$operation}Result>{$items}</{$operation}Result></{$operation}Response>");
}

function read(SoapRequest $request, #[SensitiveParameter] string $body): mixed
{
    return (new NmbrsAccountingConnector(Server::Netherlands))->send($request, new MockClient([MockResponse::make($body)]))->dto();
}

/**
 * @return array<string, array{Closure(): SoapRequest, string, string, array<string, string>}>
 */
function readingCalls(): array
{
    $from  = new DateTimeImmutable('2026-01-15 13:45');
    $until = new DateTimeImmutable('2026-01-16');

    return [
        'login'        => [fn () => new Authenticate(ACCESS_KEY), 'Sales', 'Authenticate', ['accessKey' => ACCESS_KEY]],
        'client login' => [fn () => new AuthenticateClient(CLIENT_ID, CLIENT_SECRET, ACCESS_KEY), 'Purchase', 'AuthenticateClient', [
            'clientID' => CLIENT_ID, 'clientSecret' => CLIENT_SECRET, 'accessKey' => ACCESS_KEY,
        ]],
        'administrations' => [fn () => new Administrations(SESSION_ID), 'Sales', 'Administrations', ['sessionID' => SESSION_ID]],
        'ledger accounts' => [fn () => new GetGLAccountScheme(SESSION_ID, ADMIN_ID), 'AccountingInfo', 'GetGLAccountScheme', [
            'sessionID' => SESSION_ID, 'administrationID' => ADMIN_ID,
        ]],
        'vat codes' => [fn () => new ActiveVATCodesList(SESSION_ID, ADMIN_ID), 'VAT', 'ActiveVATCodesList', [
            'sessionID' => SESSION_ID, 'administrationID' => ADMIN_ID,
        ]],
        'language' => [fn () => new SetLanguage(SESSION_ID, 'nl'), 'VAT', 'SetLanguage', [
            'sessionID' => SESSION_ID, 'language' => 'nl',
        ]],
        'contacts' => [fn () => new GetSuppliersAndCustomers(SESSION_ID, DOMAIN_ID, ContactSearchOption::Name, 'Jansen & Zn', 2, ContactRole::Supplier), 'Contact', 'GetSuppliersAndCustomers', [
            'sessionID'     => SESSION_ID, 'domainID' => DOMAIN_ID, 'searchOption' => 'Name', 'searchValue' => 'Jansen & Zn', 'sortOrder' => 'CreatedAsc',
            'modifiedAfter' => '', 'active' => 'Active', 'pageNumber' => '2', 'contactType' => 'Supplier',
        ]],
        'transactions' => [fn () => new GetTransactionDetails(SESSION_ID, ADMIN_ID, $from, $until), 'AccountingInfo', 'GetTransactionDetails', [
            'sessionID' => SESSION_ID, 'administrationID' => ADMIN_ID, 'GLAccountCode' => '',
            'StartDate' => '2026-01-15T00:00:00', 'EndDate' => '2026-01-16T00:00:00', 'financialMode' => '1',
        ]],
        'open sales' => [fn () => new OutstandingDebtorItems(SESSION_ID, ADMIN_ID), 'Accounting', 'OutstandingDebtorItems', [
            'sessionID' => SESSION_ID, 'administrationID' => ADMIN_ID, 'includeBankTransactions' => 'false', 'sortOrder' => 'DateAsc',
        ]],
        'open purchases' => [fn () => new OutstandingCreditorItems(SESSION_ID, ADMIN_ID), 'Accounting', 'OutstandingCreditorItems', [
            'sessionID' => SESSION_ID, 'administrationID' => ADMIN_ID, 'includeBankTransactions' => 'false', 'sortOrder' => 'DateAsc',
        ]],
    ];
}

it('sends the parameters of the wsdl in order', function (Closure $make, string $service, string $operation, array $parameters): void {
    $pending  = (new NmbrsAccountingConnector(Server::Netherlands))->createPendingRequest($make());
    $document = new DOMDocument();
    $document->loadXML((string) $pending->body());
    $call = $document->documentElement->firstElementChild->firstElementChild;
    $sent = [];

    foreach ($call->childNodes as $parameter) {
        $sent[$parameter->localName] = $parameter->textContent;
        expect($parameter->namespaceURI)->toBe('http://www.theyukicompany.com/')
            ->and($parameter->getAttributeNS('http://www.w3.org/2001/XMLSchema-instance', 'nil'))->toBe('modifiedAfter' === $parameter->localName ? 'true' : '');
    }

    expect($pending->getUrl())->toBe("https://api.yukiworks.nl/ws/{$service}.asmx")
        ->and($pending->headers()->get('SOAPAction'))->toBe("\"http://www.theyukicompany.com/{$operation}\"")
        ->and("{{$call->namespaceURI}}{$call->localName}")->toBe("{http://www.theyukicompany.com/}{$operation}")
        ->and($sent)->toBe($parameters);
})->with(readingCalls());

it('keeps every credential out of exceptions and dumps', function (Closure $make): void {
    $secrets = [ACCESS_KEY, CLIENT_ID, CLIENT_SECRET, SESSION_ID];
    $request = $make();
    ob_start();
    var_dump($request);
    $dump = ob_get_clean() . print_r($request, true) . reachableStrings($request);

    foreach ([soapFault('Refused: ' . implode(' ', $secrets)), '<no-result/>', null] as $body) {
        $exception = null;

        try {
            (new NmbrsAccountingConnector(Server::Netherlands))->send($make(), new MockClient([null === $body ? timeout() : MockResponse::make($body)]))->dto();
        } catch (NmbrsAccountingException $exception) {
        }

        expect($exception)->not->toBeNull();
        $dump .= $exception . reachableStrings($exception);
    }

    $sent = array_filter($secrets, static fn (string $secret): bool => str_contains((string) $request->body(), $secret));
    expect($sent)->not->toBe([]);

    foreach ($sent as $secret) {
        expect(str_contains($dump, $secret))->toBeFalse("found {$secret}");
    }
})->with(array_map(static fn (array $call): array => [$call[0]], readingCalls()));

it('refuses an empty credential or id and keeps the others out of the trace', function (Closure $make, string $field): void {
    $thrown = null;

    try {
        $make();
    } catch (NmbrsAccountingException $thrown) {
    }

    $trace = array_filter($thrown?->getTrace() ?? [], static fn (array $frame): bool => str_starts_with($frame['class'] ?? '', 'Qopli\\'));

    expect($thrown?->getMessage())->toContain("{$field} is verplicht")
        ->and(reachableStrings($trace))->not->toContain('Geheim');
})->with([
    'access key'     => [fn () => new Authenticate(' '), 'accessKey'],
    'client id'      => [fn () => new AuthenticateClient('', 'Geheim', 'Geheim'), 'clientID'],
    'client secret'  => [fn () => new AuthenticateClient('Geheim', '', 'Geheim'), 'clientSecret'],
    'session'        => [fn () => new Administrations(''), 'sessionID'],
    'administration' => [fn () => new GetGLAccountScheme('Geheim', ''), 'administrationID'],
    'domain'         => [fn () => new GetSuppliersAndCustomers('Geheim', '', ContactSearchOption::Name, 'Geheim'), 'domainID'],
]);

it('returns the session id of both logins', function (): void {
    // The official example of AuthenticateClient wraps the result in AuthenticateResponse.
    $client = soapBody('<AuthenticateResponse xmlns="http://www.theyukicompany.com/"><AuthenticateClientResult>' . SESSION_ID . '</AuthenticateClientResult></AuthenticateResponse>');

    expect(read(new Authenticate(ACCESS_KEY), listResponse('Authenticate', SESSION_ID)))->toBe(SESSION_ID)
        ->and(read(new AuthenticateClient(CLIENT_ID, CLIENT_SECRET, ACCESS_KEY), $client))->toBe(SESSION_ID);
});

it('accepts the empty answer to a language and refuses another one', function (): void {
    expect(read(new SetLanguage(SESSION_ID, 'nl'), soapBody('<SetLanguageResponse xmlns="http://www.theyukicompany.com/"/>')))->toBeNull()
        ->and(fn () => read(new SetLanguage(SESSION_ID, 'nl'), soapBody('')))->toThrow(NmbrsAccountingException::class, 'geen SetLanguageResponse');
});

it('refuses a login without a session id', function (string $content): void {
    read(new Authenticate(ACCESS_KEY), listResponse('Authenticate', $content));
})->with(['', 'Invalid access key'])->throws(NmbrsAccountingException::class, 'AuthenticateResult is leeg of onleesbaar');

it('reads administrations', function (): void {
    $xml = '<Administrations xmlns=""><Administration ID="' . ADMIN_ID . '"><Name>Voorbeeld BV</Name><CoCNumber>12345678</CoCNumber><DomainID>' . DOMAIN_ID . '</DomainID><Active>true</Active><StartDate>2026-01-01</StartDate></Administration></Administrations>';

    expect(read(new Administrations(SESSION_ID), listResponse('Administrations', $xml)))
        ->toEqual([new Administration(ADMIN_ID, 'Voorbeeld BV', DOMAIN_ID, true, '12345678', '', new DateTimeImmutable('2026-01-01'))]);
});

it('reads ledger accounts, disabled ones included', function (): void {
    $xml = '<GlAccount><code>80000</code><type>1</type><subtype>16</subtype><isEnabled>true</isEnabled><descripton>Omzet</descripton></GlAccount>'
        . '<GlAccount><code>80001</code><type>1</type><subtype>0</subtype><isEnabled>false</isEnabled></GlAccount>';

    expect(read(new GetGLAccountScheme(SESSION_ID, ADMIN_ID), listResponse('GetGLAccountScheme', $xml)))
        ->toEqual([new GlAccount('80000', 1, 16, true, 'Omzet'), new GlAccount('80001', 1, 0, false, '')]);
});

it('reads vat codes with and without a period', function (): void {
    $xml = '<VATCode><description>BTW hoog</description><type>1</type><typeDescription>Hoog</typeDescription><percentage>21.00</percentage><startDate xsi:nil="true"/><endDate xsi:nil="true"/></VATCode>'
        . '<VATCode><description>OSS</description><type>40</type><typeDescription>OSS</typeDescription><percentage>19.00</percentage><country>DE</country><startDate>2021-07-01T00:00:00</startDate><endDate xsi:nil="true"/></VATCode>';

    expect(read(new ActiveVATCodesList(SESSION_ID, ADMIN_ID), listResponse('ActiveVATCodesList', $xml)))->toEqual([
        new VatCode(1, 'BTW hoog', 'Hoog', '21.00', '', null, null),
        new VatCode(40, 'OSS', 'OSS', '19.00', 'DE', new DateTimeImmutable('2021-07-01'), null),
    ]);
});

it('reads contacts', function (): void {
    $xml = '<Contacts xmlns=""><Contact ID="c-1"><Type>Company</Type><Code>CL0005</Code><Name>Voorbeeld</Name><Postcode>1234AB</Postcode><City>Utrecht</City><Country>NL</Country><IsSupplier>True</IsSupplier><IsCustomer>False</IsCustomer><EMailWork>info@voorbeeld.test</EMailWork><VATNumber>NL000099998B57</VATNumber></Contact></Contacts>';

    expect(read(new GetSuppliersAndCustomers(SESSION_ID, DOMAIN_ID), listResponse('GetSuppliersAndCustomers', $xml)))
        ->toEqual([new ContactRecord('c-1', 'CL0005', 'Voorbeeld', '1234AB', 'Utrecht', 'NL', true, false, 'NL000099998B57', 'info@voorbeeld.test')]);
});

it('reads transactions with the reference of the invoice', function (): void {
    $xml = '<TransactionInfo><id>t-1</id><transactionDate>2026-01-15T00:00:00</transactionDate><description>Factuur</description><transactionAmount>-121.00</transactionAmount><currency>EUR</currency>'
        . '<fullName>Voorbeeld</fullName><glAccountCode>13000</glAccountCode><documentID>d-1</documentID><documentReference>VF-0001</documentReference><documentType>Sales invoice</documentType><documentFolder>TRMSales</documentFolder><contactID>c-1</contactID></TransactionInfo>';
    $day = new DateTimeImmutable('2026-01-15');

    expect(read(new GetTransactionDetails(SESSION_ID, ADMIN_ID, $day, $day), listResponse('GetTransactionDetails', $xml)))
        ->toEqual([new Transaction('t-1', $day, 'Factuur', '-121.00', 'EUR', '', 'Voorbeeld', '13000', 'd-1', 'VF-0001', 'Sales invoice', 'c-1', 'TRMSales')]);
});

it('reads open items', function (): void {
    $xml = '<OutstandingCreditorItems xmlns=""><Item ID="i-1"><Date>2026-12-14</Date><Description>Termijn 1</Description><Contact>Voorbeeld</Contact><ContactID>c-1</ContactID><OpenAmount>21.00</OpenAmount><OriginalAmount>121.00</OriginalAmount>'
        . '<Type ID="2">Inkoopfactuur</Type><Reference>LEV-1</Reference><DueDate>2027-01-16</DueDate><DocumentID>d-1</DocumentID><ContactID>c-1</ContactID></Item></OutstandingCreditorItems>';

    expect(read(new OutstandingCreditorItems(SESSION_ID, ADMIN_ID), listResponse('OutstandingCreditorItems', $xml)))->toEqual([
        new OutstandingItem('i-1', new DateTimeImmutable('2026-12-14'), 'Termijn 1', 'c-1', 'Voorbeeld', '21.00', '121.00', 'LEV-1', new DateTimeImmutable('2027-01-16'), 'd-1'),
    ])->and(read(new OutstandingDebtorItems(SESSION_ID, ADMIN_ID), listResponse('OutstandingDebtorItems', '<OutstandingDebtorItems xmlns=""/>')))->toBe([]);
});

it('tells an empty list from an unreadable response', function (): void {
    $request = new GetGLAccountScheme(SESSION_ID, ADMIN_ID);

    expect(read($request, listResponse('GetGLAccountScheme', '')))->toBe([])
        ->and(fn () => read($request, '<html><br></html>'))->toThrow(NmbrsAccountingException::class, 'geen GetGLAccountSchemeResult')
        ->and(fn () => read($request, soapBody('<GetGLAccountSchemeResponse/>')))->toThrow(NmbrsAccountingException::class, 'geen GetGLAccountSchemeResult')
        ->and(fn () => read($request, listResponse('GetGLAccountScheme', 'Invalid administration')))->toThrow(NmbrsAccountingException::class, 'wel inhoud, maar geen GlAccount');
});

it('refuses a value it cannot read without repeating the response', function (Closure $response, string $reason): void {
    $thrown = null;

    try {
        $response();
    } catch (NmbrsAccountingException $thrown) {
    }

    expect($thrown?->getMessage())->toContain($reason)
        ->and(str_contains($thrown . reachableStrings($thrown), 'Geheim'))->toBeFalse();
})->with([
    'enabled'    => [fn () => read(new GetGLAccountScheme(SESSION_ID, ADMIN_ID), listResponse('GetGLAccountScheme', '<GlAccount><type>1</type><subtype>1</subtype><isEnabled>Geheim</isEnabled></GlAccount>')), 'isEnabled is geen boolean.'],
    'percentage' => [fn () => read(new ActiveVATCodesList(SESSION_ID, ADMIN_ID), listResponse('ActiveVATCodesList', '<VATCode><type>1</type><percentage>Geheim</percentage></VATCode>')), 'percentage is geen getal.'],
    'date'       => [fn () => read(new ActiveVATCodesList(SESSION_ID, ADMIN_ID), listResponse('ActiveVATCodesList', '<VATCode><type>1</type><percentage>21</percentage><startDate>Geheim</startDate></VATCode>')), 'startDate is geen datum.'],
    'id'         => [fn () => read(new Administrations(SESSION_ID), listResponse('Administrations', '<Administration><Name>Geheim</Name></Administration>')), 'ID is leeg.'],
    'sales'      => [fn () => sendSales(MockResponse::make(str_replace(['<Succeeded>true', 'Testfactuur - 1'], ['<Succeeded>misschien', 'Geheim'], salesResponse())))->dto(), 'Succeeded is geen boolean.'],
]);
