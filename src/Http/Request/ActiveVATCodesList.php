<?php

declare(strict_types=1);

namespace Qopli\NmbrsAccountingApi\Http\Request;

use Qopli\NmbrsAccountingApi\Data\VatCode;
use Qopli\NmbrsAccountingApi\Exceptions\NmbrsAccountingException;
use Qopli\NmbrsAccountingApi\Xml\ResponseElement;
use Saloon\Http\Response;
use SensitiveParameter;

/**
 * POST VAT.asmx, operatie ActiveVATCodesList: de actieve btw-codes.
 */
final class ActiveVATCodesList extends SoapRequest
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
        parent::__construct('ActiveVATCodesList', [
            'sessionID'        => $sessionId,
            'administrationID' => $administrationId,
        ]);
    }

    public function resolveEndpoint(): string
    {
        return 'VAT.asmx';
    }

    /**
     * @return list<VatCode>
     *
     * @throws NmbrsAccountingException
     */
    public function createDtoFromResponse(#[SensitiveParameter] Response $response): array
    {
        return array_map(
            static fn (ResponseElement $item): VatCode => new VatCode(
                type: $item->integer('type'),
                description: $item->text('description'),
                typeDescription: $item->text('typeDescription'),
                percentage: $item->decimal('percentage'),
                country: $item->text('country'),
                startDate: $item->date('startDate'),
                endDate: $item->date('endDate'),
            ),
            ResponseElement::list($response->body(), 'ActiveVATCodesList', 'VATCode'),
        );
    }
}
