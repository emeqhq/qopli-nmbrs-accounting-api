<?php

declare(strict_types=1);

namespace Qopli\NmbrsAccountingApi\Http\Request;

use DOMDocument;
use Qopli\NmbrsAccountingApi\Data\Field;
use Qopli\NmbrsAccountingApi\Exceptions\NmbrsAccountingException;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Repositories\Body\StringBodyRepository;
use SensitiveParameter;
use SensitiveParameterValue;

/**
 * SOAP 1.1-aanroep met benoemde parameters en eventueel een factuurdocument in `xmlDoc`. Bewaart de
 * body afgeschermd, zodat een dump van de request geen sleutel, sessie-id of document toont.
 */
abstract class SoapRequest extends Request implements HasBody
{
    private const string SERVICE_NAMESPACE = 'http://www.theyukicompany.com/';
    private const string SOAP_NAMESPACE    = 'http://schemas.xmlsoap.org/soap/envelope/';

    /** @var list<string> */
    private const array CREDENTIALS = ['accessKey', 'clientID', 'clientSecret', 'sessionID', 'sessionId'];

    /** @var list<string> */
    private const array MAY_BE_EMPTY = ['GLAccountCode', 'searchValue', 'modifiedAfter'];

    protected Method $method = Method::POST;

    private readonly SensitiveParameterValue $envelope;
    private readonly SensitiveParameterValue $credentials;

    /**
     * @param  array<string, string|null>  $parameters  op volgorde van de WSDL; null wordt `xsi:nil`
     *
     * @throws NmbrsAccountingException
     */
    public function __construct(
        private readonly string $operation,
        #[SensitiveParameter]
        array $parameters,
        #[SensitiveParameter]
        ?DOMDocument $invoices = null,
    ) {
        foreach ($parameters as $name => $value) {
            if ( ! in_array($name, self::MAY_BE_EMPTY, true)) {
                Field::required($name, $value);
            }

            Field::text($name, $value ?? '');
        }

        $this->credentials = new SensitiveParameterValue(array_values(array_intersect_key($parameters, array_flip(self::CREDENTIALS))));
        $this->envelope    = new SensitiveParameterValue($this->envelope($parameters, $invoices));
    }

    public function body(): StringBodyRepository
    {
        return new StringBodyRepository($this->envelope->getValue());
    }

    /**
     * Haalt sleutels, het sessie-id en lange base64-reeksen uit tekst van de service.
     */
    public function redact(#[SensitiveParameter] ?string $text): ?string
    {
        return null === $text ? null : preg_replace('#[A-Za-z0-9+/=]{40,}#', '[weggelaten]', str_ireplace($this->credentials->getValue(), '[weggelaten]', $text));
    }

    /**
     * @return array<string, string>
     */
    protected function defaultHeaders(): array
    {
        return [
            'Accept'       => 'text/xml',
            'Content-Type' => 'text/xml; charset=utf-8',
            'SOAPAction'   => '"' . self::SERVICE_NAMESPACE . $this->operation . '"',
        ];
    }

    /**
     * @param  array<string, string|null>  $parameters
     */
    private function envelope(#[SensitiveParameter] array $parameters, #[SensitiveParameter] ?DOMDocument $invoices): string
    {
        $document = new DOMDocument('1.0', 'UTF-8');
        $envelope = $document->createElementNS(self::SOAP_NAMESPACE, 'soap:Envelope');
        $body     = $document->createElementNS(self::SOAP_NAMESPACE, 'soap:Body');
        $call     = $document->createElementNS(self::SERVICE_NAMESPACE, $this->operation);

        $document->appendChild($envelope)->appendChild($body)->appendChild($call);

        foreach ($parameters as $name => $value) {
            $element = $document->createElementNS(self::SERVICE_NAMESPACE, $name);
            $call->appendChild($element);

            if (null === $value) {
                $element->setAttributeNS('http://www.w3.org/2001/XMLSchema-instance', 'xsi:nil', 'true');
            } else {
                $element->textContent = $value;
            }
        }

        if (null !== $invoices) {
            $xmlDoc = $document->createElementNS(self::SERVICE_NAMESPACE, 'xmlDoc');
            $call->appendChild($xmlDoc)->appendChild($document->importNode($invoices->documentElement, true));
        }

        return (string) $document->saveXML();
    }
}
