<?php

declare(strict_types=1);

namespace Qopli\NmbrsAccountingApi\Data;

use DateTimeInterface;
use Qopli\NmbrsAccountingApi\Enums\PurchasePaymentMethod;
use Qopli\NmbrsAccountingApi\Exceptions\NmbrsAccountingException;
use SensitiveParameter;

/**
 * Inkoopfactuur voor ProcessPurchaseInvoices. `paymentReference` is vrije tekst, `paymentId` is
 * het gestructureerde betalingskenmerk.
 */
final readonly class PurchaseInvoice
{
    /**
     * @param  list<PurchaseInvoiceLine>  $lines
     *
     * @throws NmbrsAccountingException
     */
    public function __construct(
        public string $reference,
        public DateTimeInterface $date,
        public string $invoiceAmount,
        public string $invoiceVatAmount,
        #[SensitiveParameter]
        public Contact $contact,
        #[SensitiveParameter]
        public array $lines,
        public AttachedDocument $document,
        public bool $process = false,
        public ?DateTimeInterface $dueDate = null,
        public ?string $currency = null,
        public ?string $subject = null,
        public PurchasePaymentMethod $paymentMethod = PurchasePaymentMethod::ElectronicTransfer,
        public ?string $paymentReference = null,
        public ?string $paymentId = null,
        public ?string $projectCode = null,
        public ?string $remarks = null,
    ) {
        Field::required('Reference', $reference);
        Field::required('InvoiceLines', $lines);
        Field::required('Contact/FullName', $contact->fullName);
        Field::required('Contact/CountryCode', $contact->countryCode);
        Field::decimal('InvoiceAmount', $invoiceAmount);
        Field::decimal('InvoiceVATAmount', $invoiceVatAmount);

        if (PurchasePaymentMethod::ElectronicTransfer === $paymentMethod) {
            Field::required('Contact/BankAccount', $contact->bankAccount);
        }

        if (5 > mb_strlen($document->fileName)) {
            throw NmbrsAccountingException::invalidField('DocumentFileName', 'moet minstens 5 tekens lang zijn');
        }
    }
}
