<?php

declare(strict_types=1);

namespace Qopli\NmbrsAccountingApi\Http\Request;

use DOMDocument;
use DOMElement;
use Qopli\NmbrsAccountingApi\Data\Field;
use Qopli\NmbrsAccountingApi\Exceptions\NmbrsAccountingException;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Repositories\Body\StringBodyRepository;
use SensitiveParameter;
use SensitiveParameterValue;

/**
 * SOAP 1.1-aanroep met een factuurdocument in `xmlDoc`. Bewaart de body afgeschermd, zodat een
 * dump van de request geen sessie-id of document toont.
 */
abstract class SoapRequest extends Request implements HasBody
{
    private const string SERVICE_NAMESPACE = 'http://www.theyukicompany.com/';
    private const string SOAP_NAMESPACE    = 'http://schemas.xmlsoap.org/soap/envelope/';

    protected Method $method = Method::POST;

    private readonly SensitiveParameterValue $envelope;
    private readonly SensitiveParameterValue $sessionId;

    /**
     * @throws NmbrsAccountingException
     */
    public function __construct(
        #[SensitiveParameter]
        string $sessionId,
        #[SensitiveParameter]
        string $administrationId,
        private readonly string $operation,
        #[SensitiveParameter]
        DOMDocument $invoices,
    ) {
        Field::required('sessionId', $sessionId);
        Field::text('sessionId', $sessionId);
        Field::required('administrationId', $administrationId);
        Field::text('administrationId', $administrationId);

        $this->sessionId = new SensitiveParameterValue($sessionId);
        $this->envelope  = new SensitiveParameterValue($this->envelope($sessionId, $administrationId, $invoices));
    }

    public function body(): StringBodyRepository
    {
        return new StringBodyRepository($this->envelope->getValue());
    }

    /**
     * Haalt het sessie-id en lange base64-reeksen uit tekst van de service.
     */
    public function redact(#[SensitiveParameter] ?string $text): ?string
    {
        return null === $text ? null : preg_replace('#[A-Za-z0-9+/=]{40,}#', '[weggelaten]', str_ireplace($this->sessionId->getValue(), '[weggelaten]', $text));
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

    private function envelope(#[SensitiveParameter] string $sessionId, #[SensitiveParameter] string $administrationId, #[SensitiveParameter] DOMDocument $invoices): string
    {
        $document = new DOMDocument('1.0', 'UTF-8');
        $envelope = $document->createElementNS(self::SOAP_NAMESPACE, 'soap:Envelope');
        $body     = $document->createElementNS(self::SOAP_NAMESPACE, 'soap:Body');
        $call     = $document->createElementNS(self::SERVICE_NAMESPACE, $this->operation);
        $xmlDoc   = $document->createElementNS(self::SERVICE_NAMESPACE, 'xmlDoc');

        $document->appendChild($envelope)->appendChild($body)->appendChild($call);
        $call->append($this->parameter($document, 'sessionId', $sessionId), $this->parameter($document, 'administrationId', $administrationId), $xmlDoc);
        $xmlDoc->appendChild($document->importNode($invoices->documentElement, true));

        return (string) $document->saveXML();
    }

    private function parameter(DOMDocument $document, string $name, #[SensitiveParameter] string $value): DOMElement
    {
        $element              = $document->createElementNS(self::SERVICE_NAMESPACE, $name);
        $element->textContent = $value;

        return $element;
    }
}
