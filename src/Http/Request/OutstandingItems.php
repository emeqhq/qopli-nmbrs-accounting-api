<?php

declare(strict_types=1);

namespace Qopli\NmbrsAccountingApi\Http\Request;

use Qopli\NmbrsAccountingApi\Data\OutstandingItem;
use Qopli\NmbrsAccountingApi\Exceptions\NmbrsAccountingException;
use Qopli\NmbrsAccountingApi\Xml\ResponseElement;
use Saloon\Http\Response;
use SensitiveParameter;

/**
 * POST Accounting.asmx: de posten die nu openstaan bij debiteuren of crediteuren, oudste eerst.
 */
abstract class OutstandingItems extends SoapRequest
{
    protected const string OPERATION = '';

    /**
     * @throws NmbrsAccountingException
     */
    final public function __construct(
        #[SensitiveParameter]
        string $sessionId,
        #[SensitiveParameter]
        string $administrationId,
    ) {
        parent::__construct(static::OPERATION, [
            'sessionID'               => $sessionId,
            'administrationID'        => $administrationId,
            'includeBankTransactions' => 'false',
            'sortOrder'               => 'DateAsc',
        ]);
    }

    public function resolveEndpoint(): string
    {
        return 'Accounting.asmx';
    }

    /**
     * @return list<OutstandingItem>
     *
     * @throws NmbrsAccountingException
     */
    public function createDtoFromResponse(#[SensitiveParameter] Response $response): array
    {
        return array_map(
            static fn (ResponseElement $item): OutstandingItem => new OutstandingItem(
                id: $item->attribute('ID'),
                date: $item->date('Date'),
                description: $item->text('Description'),
                contactId: $item->text('ContactID'),
                contactName: $item->text('Contact'),
                openAmount: $item->decimal('OpenAmount'),
                originalAmount: $item->decimal('OriginalAmount'),
                reference: $item->text('Reference'),
                dueDate: $item->date('DueDate'),
                documentId: $item->text('DocumentID'),
            ),
            ResponseElement::list($response->body(), static::OPERATION, 'Item'),
        );
    }
}
