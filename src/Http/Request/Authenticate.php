<?php

declare(strict_types=1);

namespace Qopli\NmbrsAccountingApi\Http\Request;

use Qopli\NmbrsAccountingApi\Exceptions\NmbrsAccountingException;
use Qopli\NmbrsAccountingApi\Xml\ResponseElement;
use Saloon\Http\Response;
use SensitiveParameter;

/**
 * POST Sales.asmx, operatie Authenticate: wisselt een API-sleutel in voor een sessie-id. Voor verkoop en lezen.
 */
final class Authenticate extends SoapRequest
{
    /**
     * @throws NmbrsAccountingException
     */
    public function __construct(
        #[SensitiveParameter]
        string $accessKey,
    ) {
        parent::__construct('Authenticate', [
            'accessKey' => $accessKey,
        ]);
    }

    public function resolveEndpoint(): string
    {
        return 'Sales.asmx';
    }

    /**
     * @throws NmbrsAccountingException
     */
    public function createDtoFromResponse(#[SensitiveParameter] Response $response): string
    {
        return ResponseElement::find($response->body(), 'AuthenticateResult', 'Authenticate')->token();
    }
}
