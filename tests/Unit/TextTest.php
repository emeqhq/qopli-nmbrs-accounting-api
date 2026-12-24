<?php

declare(strict_types=1);

use Qopli\NmbrsAccountingApi\Exceptions\NmbrsAccountingException;
use Qopli\NmbrsAccountingApi\Xml\SalesInvoicesXml;

it('keeps special characters intact in a round trip', function (): void {
    $text     = 'Café & Zn. <"Ñandú"> \'€ 5\' ]]>';
    $document = new DOMDocument();
    $document->loadXML((string) SalesInvoicesXml::build([salesInvoice(['subject' => $text])])->saveXML());

    expect(xmlValue($document, 'SalesInvoice/Subject'))->toBe($text);
});

it('refuses text that XML cannot hold', function (string $text): void {
    expect(fn () => SalesInvoicesXml::build([salesInvoice(['subject' => $text])]))
        ->toThrow(NmbrsAccountingException::class, 'Subject');
})->with([
    'control character' => "Advies\x0B",
    'not utf-8'         => "Caf\xE9",
]);
