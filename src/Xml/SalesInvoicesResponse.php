<?php

declare(strict_types=1);

namespace Qopli\NmbrsAccountingApi\Xml;

use DOMElement;
use Qopli\NmbrsAccountingApi\Data\SalesInvoiceResult;
use Qopli\NmbrsAccountingApi\Data\SalesInvoicesResult;
use Qopli\NmbrsAccountingApi\Exceptions\NmbrsAccountingException;
use SensitiveParameter;

/**
 * Leest het antwoord op ProcessSalesInvoices. Zoekt op elementnaam zonder namespace, want de
 * officiële voorbeelden gebruiken de namespace verschillend.
 */
final class SalesInvoicesResponse
{
    private const string OPERATION = 'ProcessSalesInvoices';

    /**
     * @throws NmbrsAccountingException
     */
    public static function parse(#[SensitiveParameter] string $body): SalesInvoicesResult
    {
        $response = ResponseDocument::load($body)?->getElementsByTagNameNS('*', 'SalesInvoicesImportResponse')->item(0);

        if ( ! $response instanceof DOMElement) {
            throw NmbrsAccountingException::unexpectedResponse(self::OPERATION, 'geen SalesInvoicesImportResponse');
        }

        $invoices = [];

        foreach ($response->getElementsByTagNameNS('*', 'Invoice') as $invoice) {
            $invoices[] = new SalesInvoiceResult(
                succeeded: self::boolean($invoice, 'Succeeded'),
                processed: self::boolean($invoice, 'Processed'),
                reference: self::text($invoice, 'Reference'),
                subject: self::text($invoice, 'Subject'),
                message: self::text($invoice, 'Message'),
            );
        }

        return new SalesInvoicesResult(
            totalSucceeded: self::integer($response, 'TotalSucceeded'),
            totalFailed: self::integer($response, 'TotalFailed'),
            totalSkipped: self::integer($response, 'TotalSkipped'),
            invoices: $invoices,
        );
    }

    private static function text(#[SensitiveParameter] DOMElement $parent, string $name): string
    {
        return $parent->getElementsByTagNameNS('*', $name)->item(0)->textContent ?? '';
    }

    private static function integer(#[SensitiveParameter] DOMElement $parent, string $name): int
    {
        $value = filter_var(self::text($parent, $name), FILTER_VALIDATE_INT);

        return false === $value ? throw NmbrsAccountingException::unexpectedResponse(self::OPERATION, "{$name} is geen getal") : $value;
    }

    private static function boolean(#[SensitiveParameter] DOMElement $parent, string $name): bool
    {
        return match (self::text($parent, $name)) {
            'true', '1'  => true,
            'false', '0' => false,
            default      => throw NmbrsAccountingException::unexpectedResponse(self::OPERATION, "{$name} is geen boolean"),
        };
    }
}
