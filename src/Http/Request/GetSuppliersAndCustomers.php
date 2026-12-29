<?php

declare(strict_types=1);

namespace Qopli\NmbrsAccountingApi\Http\Request;

use Qopli\NmbrsAccountingApi\Data\ContactRecord;
use Qopli\NmbrsAccountingApi\Enums\ContactRole;
use Qopli\NmbrsAccountingApi\Enums\ContactSearchOption;
use Qopli\NmbrsAccountingApi\Exceptions\NmbrsAccountingException;
use Qopli\NmbrsAccountingApi\Xml\ResponseElement;
use Saloon\Http\Response;
use SensitiveParameter;

/**
 * POST Contact.asmx, operatie GetSuppliersAndCustomers: actieve klanten en leveranciers, per pagina.
 */
final class GetSuppliersAndCustomers extends SoapRequest
{
    /**
     * @throws NmbrsAccountingException
     */
    public function __construct(
        #[SensitiveParameter]
        string $sessionId,
        #[SensitiveParameter]
        string $domainId,
        ContactSearchOption $searchOption = ContactSearchOption::All,
        #[SensitiveParameter]
        string $searchValue = '',
        int $page = 1,
        ContactRole $role = ContactRole::Both,
    ) {
        parent::__construct('GetSuppliersAndCustomers', [
            'sessionID'     => $sessionId,
            'domainID'      => $domainId,
            'searchOption'  => $searchOption->value,
            'searchValue'   => $searchValue,
            'sortOrder'     => 'CreatedAsc',
            'modifiedAfter' => null,
            'active'        => 'Active',
            'pageNumber'    => (string) $page,
            'contactType'   => $role->value,
        ]);
    }

    public function resolveEndpoint(): string
    {
        return 'Contact.asmx';
    }

    /**
     * @return list<ContactRecord>
     *
     * @throws NmbrsAccountingException
     */
    public function createDtoFromResponse(#[SensitiveParameter] Response $response): array
    {
        return array_map(
            static fn (ResponseElement $item): ContactRecord => new ContactRecord(
                id: $item->attribute('ID'),
                code: $item->text('Code'),
                name: $item->text('Name'),
                postcode: $item->text('Postcode'),
                city: $item->text('City'),
                country: $item->text('Country'),
                isSupplier: $item->boolean('IsSupplier'),
                isCustomer: $item->boolean('IsCustomer'),
                vatNumber: $item->text('VATNumber'),
                email: $item->text('EMailWork'),
            ),
            ResponseElement::list($response->body(), 'GetSuppliersAndCustomers', 'Contact'),
        );
    }
}
