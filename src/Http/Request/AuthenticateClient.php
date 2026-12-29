<?php

declare(strict_types=1);

namespace Qopli\NmbrsAccountingApi\Http\Request;

use Qopli\NmbrsAccountingApi\Exceptions\NmbrsAccountingException;
use Qopli\NmbrsAccountingApi\Xml\ResponseElement;
use Saloon\Http\Response;
use SensitiveParameter;

/**
 * POST Purchase.asmx, operatie AuthenticateClient: wisselt Client-ID, Client-Secret en API-sleutel in voor een sessie-id. Voor inkoop.
 */
final class AuthenticateClient extends SoapRequest
{
    /**
     * @throws NmbrsAccountingException
     */
    public function __construct(
        #[SensitiveParameter]
        string $clientId,
        #[SensitiveParameter]
        string $clientSecret,
        #[SensitiveParameter]
        string $accessKey,
    ) {
        parent::__construct('AuthenticateClient', [
            'clientID'     => $clientId,
            'clientSecret' => $clientSecret,
            'accessKey'    => $accessKey,
        ]);
    }

    public function resolveEndpoint(): string
    {
        return 'Purchase.asmx';
    }

    /**
     * @throws NmbrsAccountingException
     */
    public function createDtoFromResponse(#[SensitiveParameter] Response $response): string
    {
        return ResponseElement::find($response->body(), 'AuthenticateClientResult', 'AuthenticateClient')->token();
    }
}
