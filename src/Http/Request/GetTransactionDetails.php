<?php

declare(strict_types=1);

namespace Qopli\NmbrsAccountingApi\Http\Request;

use DateTimeInterface;
use Qopli\NmbrsAccountingApi\Data\Transaction;
use Qopli\NmbrsAccountingApi\Exceptions\NmbrsAccountingException;
use Qopli\NmbrsAccountingApi\Xml\ResponseElement;
use Saloon\Http\Response;
use SensitiveParameter;

/**
 * POST AccountingInfo.asmx, operatie GetTransactionDetails: de boekingsregels op alle grootboekrekeningen in een periode.
 */
final class GetTransactionDetails extends SoapRequest
{
    /**
     * @throws NmbrsAccountingException
     */
    public function __construct(
        #[SensitiveParameter]
        string $sessionId,
        #[SensitiveParameter]
        string $administrationId,
        DateTimeInterface $from,
        DateTimeInterface $until,
    ) {
        parent::__construct('GetTransactionDetails', [
            'sessionID'        => $sessionId,
            'administrationID' => $administrationId,
            'GLAccountCode'    => '',
            'StartDate'        => $from->format('Y-m-d\T00:00:00'),
            'EndDate'          => $until->format('Y-m-d\T00:00:00'),
            'financialMode'    => '1',
        ]);
    }

    public function resolveEndpoint(): string
    {
        return 'AccountingInfo.asmx';
    }

    /**
     * @return list<Transaction>
     *
     * @throws NmbrsAccountingException
     */
    public function createDtoFromResponse(#[SensitiveParameter] Response $response): array
    {
        return array_map(
            static fn (ResponseElement $item): Transaction => new Transaction(
                id: $item->text('id'),
                date: $item->date('transactionDate'),
                description: $item->text('description'),
                amount: $item->decimal('transactionAmount'),
                currency: $item->text('currency'),
                contactCode: $item->text('contactCode'),
                contactName: $item->text('fullName'),
                glAccountCode: $item->text('glAccountCode'),
                documentId: $item->text('documentID'),
                documentReference: $item->text('documentReference'),
                documentType: $item->text('documentType'),
                contactId: $item->text('contactID'),
                documentFolder: $item->text('documentFolder'),
            ),
            ResponseElement::list($response->body(), 'GetTransactionDetails', 'TransactionInfo'),
        );
    }
}
