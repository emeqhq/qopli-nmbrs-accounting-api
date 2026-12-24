# Changelog

Alle noemenswaardige wijzigingen aan `qopli/nmbrs-accounting-api`. Volgt [Keep a Changelog](https://keepachangelog.com/nl/1.1.0/) en [Semantic Versioning](https://semver.org/lang/nl/).

## [0.1.0] - 2026-12-24

### Added
- `ProcessSalesInvoices` en `ProcessPurchaseInvoices` als SOAP 1.1-request voor de Nederlandse en de Belgische server.
- DTO's voor verkoop- en inkoopfacturen, met controle op verplichte velden en op het aantal decimalen voordat er iets wordt verstuurd.
- `SalesInvoicesResult`: de uitkomst per verkoopfactuur, met `succeeded` en `message` zoals het schema van het antwoord ze beschrijft.
- `NmbrsAccountingException` voor elke fout, zonder sessie-id, request-body of document.
