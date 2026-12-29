<?php

declare(strict_types=1);

namespace Qopli\NmbrsAccountingApi\Http\Request;

use Qopli\NmbrsAccountingApi\Data\GlAccount;
use Qopli\NmbrsAccountingApi\Exceptions\NmbrsAccountingException;
use Qopli\NmbrsAccountingApi\Xml\ResponseElement;
use Saloon\Http\Response;
use SensitiveParameter;

/**
 * POST AccountingInfo.asmx, operatie GetGLAccountScheme: alle grootboekrekeningen.
 */
final class GetGLAccountScheme extends SoapRequest
{
    /**
     * @throws NmbrsAccountingException
     */
    public function __construct(
        #[SensitiveParameter]
        string $sessionId,
        #[SensitiveParameter]
        string $administrationId,
    ) {
        parent::__construct('GetGLAccountScheme', [
            'sessionID'        => $sessionId,
            'administrationID' => $administrationId,
        ]);
    }

    public function resolveEndpoint(): string
    {
        return 'AccountingInfo.asmx';
    }

    /**
     * @return list<GlAccount>
     *
     * @throws NmbrsAccountingException
     */
    public function createDtoFromResponse(#[SensitiveParameter] Response $response): array
    {
        return array_map(
            static fn (ResponseElement $item): GlAccount => new GlAccount(
                code: $item->text('code'),
                type: $item->integer('type'),
                subtype: $item->integer('subtype'),
                enabled: $item->boolean('isEnabled'),
                description: $item->text('descripton'),
            ),
            ResponseElement::list($response->body(), 'GetGLAccountScheme', 'GlAccount'),
        );
    }
}
