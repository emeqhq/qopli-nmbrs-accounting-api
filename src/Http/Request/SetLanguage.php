<?php

declare(strict_types=1);

namespace Qopli\NmbrsAccountingApi\Http\Request;

use Qopli\NmbrsAccountingApi\Exceptions\NmbrsAccountingException;
use Qopli\NmbrsAccountingApi\Xml\ResponseElement;
use Saloon\Http\Response;
use SensitiveParameter;

/**
 * POST VAT.asmx, operatie SetLanguage: de taal van de omschrijvingen in deze sessie.
 */
final class SetLanguage extends SoapRequest
{
    /**
     * @param  string  $language  code uit `SupportedLanguages`, zoals `nl`
     *
     * @throws NmbrsAccountingException
     */
    public function __construct(
        #[SensitiveParameter]
        string $sessionId,
        string $language,
    ) {
        parent::__construct('SetLanguage', [
            'sessionID' => $sessionId,
            'language'  => $language,
        ]);
    }

    public function resolveEndpoint(): string
    {
        return 'VAT.asmx';
    }

    /**
     * Het antwoord is leeg; roep `dto()` aan om te controleren dat het er is.
     *
     * @throws NmbrsAccountingException
     */
    public function createDtoFromResponse(#[SensitiveParameter] Response $response): null
    {
        ResponseElement::find($response->body(), 'SetLanguageResponse', 'SetLanguage');

        return null;
    }
}
