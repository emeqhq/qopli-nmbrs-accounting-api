<?php

declare(strict_types=1);

namespace Qopli\NmbrsAccountingApi\Http\Request;

use Qopli\NmbrsAccountingApi\Data\Field;
use Qopli\NmbrsAccountingApi\Data\SalesInvoice;
use Qopli\NmbrsAccountingApi\Data\SalesInvoicesResult;
use Qopli\NmbrsAccountingApi\Exceptions\NmbrsAccountingException;
use Qopli\NmbrsAccountingApi\Xml\SalesInvoicesResponse;
use Qopli\NmbrsAccountingApi\Xml\SalesInvoicesXml;
use Saloon\Http\Response;
use SensitiveParameter;

/**
 * POST Sales.asmx, operatie ProcessSalesInvoices: een of meer verkoopfacturen.
 */
final class ProcessSalesInvoices extends SoapRequest
{
    /**
     * @param  list<SalesInvoice>  $invoices
     *
     * @throws NmbrsAccountingException
     */
    public function __construct(
        #[SensitiveParameter]
        string $sessionId,
        #[SensitiveParameter]
        string $administrationId,
        #[SensitiveParameter]
        array $invoices,
    ) {
        Field::required('SalesInvoice', $invoices);

        parent::__construct('ProcessSalesInvoices', ['sessionId' => $sessionId, 'administrationId' => $administrationId], SalesInvoicesXml::build($invoices));
    }

    public function resolveEndpoint(): string
    {
        return 'Sales.asmx';
    }

    /**
     * @throws NmbrsAccountingException
     */
    public function createDtoFromResponse(#[SensitiveParameter] Response $response): SalesInvoicesResult
    {
        return SalesInvoicesResponse::parse($response->body());
    }
}
