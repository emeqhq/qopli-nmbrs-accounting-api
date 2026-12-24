<?php

declare(strict_types=1);

namespace Qopli\NmbrsAccountingApi\Xml;

use DOMDocument;
use DOMElement;
use SensitiveParameter;

/**
 * @internal
 */
final class ResponseDocument
{
    /**
     * Null als de body geen XML is.
     */
    public static function load(#[SensitiveParameter] string $body): ?DOMDocument
    {
        if ('' === $body) {
            return null;
        }

        $previous = libxml_use_internal_errors(true);
        $document = new DOMDocument();
        $loaded   = $document->loadXML($body, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return $loaded ? $document : null;
    }

    /**
     * De `faultstring` van een standaard SOAP 1.1-fout. Null als de body geen SOAP-fout is.
     */
    public static function faultString(#[SensitiveParameter] string $body): ?string
    {
        $fault = self::load($body)?->getElementsByTagNameNS('http://schemas.xmlsoap.org/soap/envelope/', 'Fault')->item(0);

        return $fault instanceof DOMElement ? ($fault->getElementsByTagName('faultstring')->item(0)->textContent ?? '') : null;
    }
}
