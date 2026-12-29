<?php

declare(strict_types=1);

namespace Qopli\NmbrsAccountingApi\Http\Request;

use Qopli\NmbrsAccountingApi\Data\Field;
use Qopli\NmbrsAccountingApi\Data\PurchaseInvoice;
use Qopli\NmbrsAccountingApi\Exceptions\NmbrsAccountingException;
use Qopli\NmbrsAccountingApi\Xml\PurchaseInvoicesXml;
use SensitiveParameter;

/**
 * POST Purchase.asmx, operatie ProcessPurchaseInvoices: een of meer inkoopfacturen.
 */
final class ProcessPurchaseInvoices extends SoapRequest
{
    /**
     * @param  list<PurchaseInvoice>  $invoices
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
        Field::required('PurchaseInvoice', $invoices);

        parent::__construct('ProcessPurchaseInvoices', ['sessionId' => $sessionId, 'administrationId' => $administrationId], PurchaseInvoicesXml::build($invoices));
    }

    public function resolveEndpoint(): string
    {
        return 'Purchase.asmx';
    }
}
