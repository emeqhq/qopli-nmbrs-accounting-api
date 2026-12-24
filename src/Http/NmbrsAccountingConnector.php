<?php

declare(strict_types=1);

namespace Qopli\NmbrsAccountingApi\Http;

use Qopli\NmbrsAccountingApi\Enums\Server;
use Qopli\NmbrsAccountingApi\Exceptions\NmbrsAccountingException;
use Qopli\NmbrsAccountingApi\Http\Request\SoapRequest;
use Qopli\NmbrsAccountingApi\Xml\ResponseDocument;
use ReflectionClass;
use Saloon\Exceptions\Request\FatalRequestException;
use Saloon\Exceptions\Request\RequestException;
use Saloon\Http\Connector;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Request;
use Saloon\Http\Response;
use SensitiveParameter;

/**
 * Saloon-connector voor de SOAP-services. Volgt geen redirects: een redirect kan het
 * sessie-id naar een andere host brengen.
 */
final class NmbrsAccountingConnector extends Connector
{
    public function __construct(
        private readonly Server $server,
    ) {
    }

    public function resolveBaseUrl(): string
    {
        return $this->server->baseUrl();
    }

    /**
     * @throws NmbrsAccountingException
     */
    public function send(#[SensitiveParameter] Request $request, #[SensitiveParameter] ?MockClient $mockClient = null, ?callable $handleRetry = null): Response
    {
        $operation = (new ReflectionClass($request))->getShortName();

        try {
            $response = parent::send($request, $mockClient, $handleRetry);
        } catch (FatalRequestException $e) {
            throw NmbrsAccountingException::unreachable($operation, $e);
        } catch (RequestException $e) {
            $response = $e->getResponse();
        }

        $faultString = ResponseDocument::faultString($response->body());

        if (200 !== $response->status() || null !== $faultString) {
            throw NmbrsAccountingException::refused($operation, $response->status(), $request instanceof SoapRequest ? $request->redact($faultString) : null);
        }

        return $response;
    }

    /**
     * @return array<string, bool>
     */
    protected function defaultConfig(): array
    {
        return [
            'allow_redirects' => false,
        ];
    }
}
