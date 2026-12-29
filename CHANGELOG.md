# Changelog

Alle noemenswaardige wijzigingen aan `qopli/nmbrs-accounting-api`. Volgt [Keep a Changelog](https://keepachangelog.com/nl/1.1.0/) en [Semantic Versioning](https://semver.org/lang/nl/).

## [0.5.0] - 2026-12-29

### Added
- `OutstandingDebtorItems` en `OutstandingCreditorItems`: de openstaande posten van een administratie.
- `GetSuppliersAndCustomers` neemt met `ContactRole` alleen klanten of alleen leveranciers mee, en geeft btw-nummer en e-mailadres terug.
- `Transaction` heeft `contactId` en `documentFolder`; `Administration` heeft `startDate`.

## [0.4.0] - 2026-12-29

### Changed
- `vatDescription` van `PurchaseInvoiceLine` is optioneel. Type 18 (btw 0%) boekt alleen zonder omschrijving; met omschrijving weigert de leverancier de factuur.

## [0.3.0] - 2026-12-29

### Added
- `SetLanguage`: de taal van een sessie. Zonder deze aanroep geeft `ActiveVATCodesList` Engelse namen, terwijl een inkoopfactuur een btw-code als "Niet aftrekbaar" alleen op de Nederlandse naam vindt.

## [0.2.0] - 2026-12-29

### Added
- `ProcessPurchaseInvoices` leest het antwoord: `dto()` geeft de uitkomst per inkoopfactuur, naar het voorbeeld van de leverancier.

### Changed
- **Breaking:** `SalesInvoicesResult` heet nu `InvoicesResult` en `SalesInvoiceResult` heet `InvoiceResult`, omdat de SDK bij verkoop en inkoop dezelfde velden leest.

## [0.1.0] - 2026-12-29

### Added
- `ProcessSalesInvoices` en `ProcessPurchaseInvoices` als SOAP 1.1-request voor de Nederlandse en de Belgische server.
- DTO's voor verkoop- en inkoopfacturen, met controle op verplichte velden en op het aantal decimalen voordat er iets wordt verstuurd.
- `SalesInvoicesResult`: de uitkomst per verkoopfactuur, met `succeeded` en `message` zoals het schema van het antwoord ze beschrijft.
- `Authenticate` en `AuthenticateClient`: inloggen voor verkoop en lezen, en voor inkoop.
- `Administrations`, `GetGLAccountScheme`, `ActiveVATCodesList`, `GetSuppliersAndCustomers` en `GetTransactionDetails`, elk met een DTO.
- `NmbrsAccountingException` voor elke fout, zonder sleutel, sessie-id, request-body of document.
