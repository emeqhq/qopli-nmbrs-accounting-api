# qopli/nmbrs-accounting-api

Dunne PHP-SDK voor Nmbrs Accounting (voorheen Yuki). Zet verkoop- en
inkoopfacturen om naar het SOAP/XML-formaat van de Sales- en de
Purchase-webservice en verstuurt ze met Saloon. Logt in en leest de gegevens die
je daarvoor nodig hebt. HTTP en DTO's, geen opslag en geen boekhoudkundige
keuzes.

Dit is geen product van Nmbrs of Yuki.

> Pre-1.0: elke minor release mag breken. Getest tegen één administratie in een
> testdomein van de leverancier, zie [Getest](#getest) en
> [Nog niet bewezen](#nog-niet-bewezen).

## Wat het doet

- `ProcessSalesInvoices` en `ProcessPurchaseInvoices` voor de Nederlandse
  (`api.yukiworks.nl`) en de Belgische server (`api.yukiworks.be`).
- XML in de volgorde en namespaces van de officiële schema's. De tests toetsen
  de XML tegen `SalesInvoices.xsd` en `PurchaseInvoices.xsd`.
- Verplichte velden controleren voordat er iets wordt verstuurd, ook velden die
  alleen in de toelichting van het schema verplicht heten.
- Het antwoord op verkoop- en inkoopfacturen lezen, met de uitkomst per factuur.
- Inloggen met een API-sleutel, voor inkoop samen met Client-ID en Client-Secret.
- Administraties, grootboekrekeningen, btw-codes, contacten en boekingsregels
  lezen.

## Wat het nog niet doet

- Het sessie-id bewaren of vernieuwen. Dat doet de host.
- Memoriaalboekingen en het archief.
- Opnieuw proberen en rekening houden met de daglimiet.
- Velden zoals terugkerende facturen, Peppol, kortingen, prijslijsten,
  contactpersonen en het aftrekbare deel van de btw.

## Inloggen en lezen

```php
use Qopli\NmbrsAccountingApi\Enums\Server;
use Qopli\NmbrsAccountingApi\Http\NmbrsAccountingConnector;
use Qopli\NmbrsAccountingApi\Http\Request\Administrations;
use Qopli\NmbrsAccountingApi\Http\Request\Authenticate;
use Qopli\NmbrsAccountingApi\Http\Request\GetGLAccountScheme;

$connector = new NmbrsAccountingConnector(Server::Netherlands);
$sessionId = $connector->send(new Authenticate($accessKey))->dto();

foreach ($connector->send(new Administrations($sessionId))->dto() as $administration) {
    $accounts = $connector->send(new GetGLAccountScheme($sessionId, $administration->id))->dto();
}
```

| Request | `dto()` |
|---|---|
| `Authenticate` | sessie-id voor verkoop en lezen |
| `AuthenticateClient` | sessie-id voor inkoop |
| `SetLanguage` | `null`; zet de taal van een sessie, bijvoorbeeld `nl` voor Nederlandse namen in `ActiveVATCodesList` |
| `Administrations` | `list<Administration>` |
| `GetGLAccountScheme` | `list<GlAccount>`, ook uitgeschakelde rekeningen |
| `ActiveVATCodesList` | `list<VatCode>`, zonder onderscheid tussen verkoop en inkoop |
| `GetSuppliersAndCustomers` | `list<ContactRecord>`, alleen actieve, per pagina |
| `GetTransactionDetails` | `list<Transaction>`, met `documentReference` van het document |
| `OutstandingDebtorItems` | `list<OutstandingItem>`, wat klanten nu nog moeten betalen |
| `OutstandingCreditorItems` | `list<OutstandingItem>`, wat de administratie nu nog moet betalen |

Een sessie-id is volgens de leverancier 24 uur geldig, of tot je de verbinding
sluit. Bewaar het versleuteld en hergebruik het: elke aanroep telt mee voor de daglimiet van 1000 per domein, over
alle gekoppelde software samen.

## Verkoopfactuur

```php
use Qopli\NmbrsAccountingApi\Data\AttachedDocument;
use Qopli\NmbrsAccountingApi\Data\Contact;
use Qopli\NmbrsAccountingApi\Data\SalesInvoice;
use Qopli\NmbrsAccountingApi\Data\SalesInvoiceLine;
use Qopli\NmbrsAccountingApi\Enums\Server;
use Qopli\NmbrsAccountingApi\Http\NmbrsAccountingConnector;
use Qopli\NmbrsAccountingApi\Http\Request\ProcessSalesInvoices;

$connector = new NmbrsAccountingConnector(Server::Netherlands);

$invoice = new SalesInvoice(
    contact: new Contact(code: 'D-100', fullName: 'Voorbeeld BV', countryCode: 'NL'),
    lines: [
        new SalesInvoiceLine(
            productDescription: 'Adviesuren',
            quantity: '1.5',
            salesPrice: '100.00',
            vatPercentage: '21',
            vatType: 1,
            glAccountCode: '80000',
        ),
    ],
    process: true,
    reference: 'VF-0001',
    date: new DateTimeImmutable('2026-01-15'),
    document: new AttachedDocument('VF-0001.pdf', $pdf), // ruwe bytes, geen base64
);

$result = $connector->send(new ProcessSalesInvoices($sessionId, $administrationId, [$invoice]))->dto();

foreach ($result->invoices as $outcome) {
    if ( ! $outcome->succeeded) {
        // $outcome->reference, $outcome->message
    }
}
```

Een geweigerde factuur staat in een gewoon antwoord met HTTP 200, met de reden in
`message`. De SDK geeft dan geen exception: controleer `totalFailed` en `succeeded`.
Na zes foute facturen stopt de service volgens de leverancier, dus `invoices`
kan korter zijn dan wat je verstuurde.

De waarden voor `vatType` bij verkoop staan in de
[documentatie van de Sales-webservice](https://documenter.getpostman.com/view/12207912/UVCBB51L),
bijvoorbeeld `1` voor btw hoog en `17` voor btw verlegd. Een factuur met een
negatief totaal wordt volgens de leverancier een creditnota.

## Inkoopfactuur

Voor de Purchase-webservice heb je naast de API-sleutel een Client-ID en
Client-Secret nodig. Vraag die vooraf per e-mail aan bij de support van Nmbrs
Accounting, zie de [Bronnen](#bronnen). Haal het sessie-id voor inkoop op met
`AuthenticateClient`. Het Client-Secret verloopt volgens de leverancier na een jaar.

```php
use Qopli\NmbrsAccountingApi\Data\PurchaseInvoice;
use Qopli\NmbrsAccountingApi\Data\PurchaseInvoiceLine;
use Qopli\NmbrsAccountingApi\Http\Request\ProcessPurchaseInvoices;

$invoice = new PurchaseInvoice(
    reference: 'INK-2026-7',
    date: new DateTimeImmutable('2026-01-15'),
    invoiceAmount: '121.00',
    invoiceVatAmount: '21.00',
    contact: new Contact(fullName: 'Leverancier BV', countryCode: 'NL', bankAccount: $iban),
    lines: [
        new PurchaseInvoiceLine(
            lineAmount: '100.00', // exclusief btw
            vatType: $vatType, // uit de btw-instellingen van de administratie
            vatDescription: $vatDescription, // weglaten bij type 18 (btw 0%)
            glAccountCode: '45000',
        ),
    ],
    document: new AttachedDocument('factuur.pdf', $pdf),
);

$result = $connector->send(new ProcessPurchaseInvoices($sessionId, $administrationId, [$invoice]))->dto();
```

Lees het antwoord zoals bij verkoop: controleer `totalFailed` en `succeeded`.

`bankAccount` is verplicht bij `PurchasePaymentMethod::ElectronicTransfer`, en
dat is de standaard.

## Bedragen

Bedragen zijn strings met een punt en hoogstens 2 decimalen, `quantity` mag er 4
hebben. De SDK rondt niet af: bij meer decimalen volgt een exception. Rond een
float dus zelf af, bijvoorbeeld met `number_format($bedrag, 2, '.', '')`.

Voor `salesPrice` is die grens een bewuste veilige keuze: de bronnen van de
leverancier spreken elkaar tegen, zie [Nog niet bewezen](#nog-niet-bewezen).

## Let op

- Een onbekende of lege `currency` wordt bij de service stil EUR.
- Een onbekende `glAccountCode` wordt bij de service stil een
  standaardrekening. Controleer de code vooraf.
- Een onbekende `productDescription` maakt een nieuw verkoopartikel aan. De
  service kapt de omschrijving af op 60 tekens en eist dat die uniek is.
- Wijken prijs, btw-percentage of grootboekrekening af van het bestaande
  artikel, dan gelden voor deze factuur de gegevens die je meestuurt. Ze kunnen
  ook op het artikel zelf worden opgeslagen, zie
  [Nog niet bewezen](#nog-niet-bewezen).
- Bij een bekende `code` van een contact overschrijven de adresgegevens uit de
  factuur altijd het opgeslagen adres. Laat een adresveld weg om het te behouden.

## Timeout

Saloon wacht standaard 30 seconden op een antwoord. Met veel facturen of grote
documenten kan dat te kort zijn:

```php
$connector->config()->add('timeout', 120);
```

Na een timeout is onbekend of de facturen zijn geboekt. Controleer dat met
`GetTransactionDetails` voordat je ze opnieuw verstuurt.

## Fouten

Elke fout is een `NmbrsAccountingException`.

| Situatie | `status` | `faultString` |
|---|---|---|
| Veld ontbreekt of klopt niet, er is niets verstuurd | `null` | `null` |
| Geen antwoord. Of de aanroep is verwerkt is onbekend | `null` | `null` |
| HTTP-fout zonder SOAP-fout | HTTP-status | `null` |
| SOAP-fout | HTTP-status | tekst van de service |
| Onleesbaar antwoord, bij `dto()` | `null` | `null` |

Een exception bevat geen sleutel, sessie-id, request-body of document. `faultString` is
tekst van de service en kan een factuurveld herhalen, dus log die niet zomaar.
Dit geldt voor `send()`. `sendAsync()` en pools van Saloon geven Saloons eigen
exceptions, met de hele request erin. Een dump van Saloons `Response` bevat ook
de verstuurde body.

## Getest

Gezien op 29 en 30 december 2026 in één administratie van een Nederlands
testdomein. De boekingen zijn teruggelezen met `GetTransactionDetails`.

- Een inkoopfactuur met negatieve bedragen wordt geboekt als creditnota.
- Een geweigerde factuur komt bij verkoop en inkoop in het gewone antwoord, met
  `succeeded` op `false` en de reden in `message`.
- Een verkoopfactuur met een factuurnummer dat al bestaat wordt geweigerd: "Er bestaat
  al een factuur met het factuurnummer ...".
- Inkoop met 21% en 9% btw boekt met type `11` (voorbelasting). Type `1` en `2` worden
  bij inkoop geweigerd. Type `11` met 0% ook.
- Een btw-omschrijving bij type `4` of `17` (verkoop) of type `18` (inkoop) geeft een
  weigering, ook als de tekst klopt. Zonder omschrijving boekt de factuur.
- `AuthenticateClient` geeft een sessie-id waarmee `ProcessPurchaseInvoices` boekt.
- Inloggen met een onjuiste sleutel geeft een `NmbrsAccountingException` met
  `Invalid access key` in `faultString`.
- `documentReference` in `GetTransactionDetails` is het factuurnummer dat je bij het
  boeken meestuurde als `reference`.
- `OutstandingDebtorItems` en `OutstandingCreditorItems` laten een post weg zodra hij
  helemaal is betaald. Na een deelbetaling op een verkoopfactuur is `OpenAmount` het
  bedrag dat nog openstaat.

## Nog niet bewezen

Deze punten staan niet of tegenstrijdig in de documentatie van de leverancier en
zijn niet getest:

- Of `SalesPrice` meer dan 2 decimalen mag hebben. Het huidige schema staat 14
  cijfers met 4 decimalen toe en accepteert `-68.1525`. De foutenlijst van de
  leverancier noemt juist die waarde geweigerd, met hoogstens 2 decimalen als
  regel.
- Of een afwijkende prijs, btw-percentage of grootboekrekening op een bestaand
  verkoopartikel wordt opgeslagen. De ene pagina van de leverancier zegt dat de
  nieuwe gegevens worden vastgelegd, een andere dat ze in de huidige factuur
  worden opgenomen. Voor de grootboekrekening staat er ook dat het artikel niet wijzigt.
- Of een inkoopfactuur met een factuurnummer dat al bestaat wordt geweigerd.
- Wat er gebeurt met een factuurdatum in een afgesloten boekjaar.
- Of een Client-ID die bij een testdomein is uitgegeven ook daarbuiten werkt.
- Of een sessie-id van `AuthenticateClient` ook voor verkoop en lezen geldt.
- Wat `financialMode` betekent bij `GetTransactionDetails`. De SDK stuurt `1`, zoals
  het voorbeeld van de leverancier.
- Hoeveel contacten `GetSuppliersAndCustomers` per pagina geeft. Blijf doorvragen
  tot een pagina leeg is.
- Wat er met de openstaande posten gebeurt bij één betaling voor meerdere facturen.
- Hoe snel een nieuwe factuur zichtbaar is in `GetTransactionDetails`. Ook of een factuur die nog niet is verwerkt erin staat.
- Wat `disableAutoCorrect` doet bij `ProcessPurchaseInvoices`. De WSDL noemt het
  veld optioneel, de SDK stuurt het niet mee.

## Bronnen

- Toegang tot de Purchase-webservice: [supportpagina van Nmbrs Accounting](https://support.accounting.nmbrs.com/nl/webservices-koppelingen/purchase-webservice/purchase-webservice)
- WSDL: [Sales](https://api.yukiworks.nl/ws/Sales.asmx?WSDL), [Purchase](https://api.yukiworks.nl/ws/Purchase.asmx?WSDL), [AccountingInfo](https://api.yukiworks.nl/ws/AccountingInfo.asmx?WSDL), [VAT](https://api.yukiworks.nl/ws/VAT.asmx?WSDL) en [Contact](https://api.yukiworks.nl/ws/Contact.asmx?WSDL)
- WSDL van de openstaande posten: [Accounting](https://api.yukiworks.nl/ws/Accounting.asmx?WSDL)
- Voorbeelden van aanroepen en antwoorden: [Postman-documentatie](https://documenter.getpostman.com/view/12207912/UVCBB51L)
- Schema's: [SalesInvoices.xsd](https://api.yukiworks.nl/schemas/SalesInvoices.xsd) en [PurchaseInvoices.xsd](https://api.yukiworks.nl/schemas/PurchaseInvoices.xsd)

## Tests

```bash
composer install
composer test
```

De schema's van de leverancier staan niet in deze repository. `composer test`
haalt ze eerst op met `composer schemas` en controleert de sha256. Wijzigt de
leverancier een schema, dan stopt het commando met een fout: vergelijk dan het
nieuwe schema met de SDK en pas de hash aan in `tests/fetch-schemas.php`. Na
`composer schemas` werkt ook `vendor/bin/pest`.
