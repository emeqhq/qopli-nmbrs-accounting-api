<?php

declare(strict_types=1);

namespace Qopli\NmbrsAccountingApi\Http\Request;

use Qopli\NmbrsAccountingApi\Data\Administration;
use Qopli\NmbrsAccountingApi\Exceptions\NmbrsAccountingException;
use Qopli\NmbrsAccountingApi\Xml\ResponseElement;
use Saloon\Http\Response;
use SensitiveParameter;

/**
 * POST Sales.asmx, operatie Administrations: de administraties waar de sleutel bij mag.
 */
final class Administrations extends SoapRequest
{
    /**
     * @throws NmbrsAccountingException
     */
    public function __construct(
        #[SensitiveParameter]
        string $sessionId,
    ) {
        parent::__construct('Administrations', [
            'sessionID' => $sessionId,
        ]);
    }

    public function resolveEndpoint(): string
    {
        return 'Sales.asmx';
    }

    /**
     * @return list<Administration>
     *
     * @throws NmbrsAccountingException
     */
    public function createDtoFromResponse(#[SensitiveParameter] Response $response): array
    {
        return array_map(
            static fn (ResponseElement $item): Administration => new Administration(
                id: $item->attribute('ID'),
                name: $item->text('Name'),
                domainId: $item->text('DomainID'),
                active: $item->boolean('Active'),
                cocNumber: $item->text('CoCNumber'),
                vatNumber: $item->text('VATNumber'),
                startDate: $item->date('StartDate'),
            ),
            ResponseElement::list($response->body(), 'Administrations', 'Administration'),
        );
    }
}
