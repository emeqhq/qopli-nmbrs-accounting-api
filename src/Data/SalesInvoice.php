<?php

declare(strict_types=1);

namespace Qopli\NmbrsAccountingApi\Data;

use DateTimeInterface;
use Qopli\NmbrsAccountingApi\Exceptions\NmbrsAccountingException;
use SensitiveParameter;

/**
 * Verkoopfactuur voor ProcessSalesInvoices.
 */
final readonly class SalesInvoice
{
    /**
     * @param  list<SalesInvoiceLine>  $lines
     *
     * @throws NmbrsAccountingException
     */
    public function __construct(
        #[SensitiveParameter]
        public Contact $contact,
        #[SensitiveParameter]
        public array $lines,
        public bool $process = false,
        public ?string $reference = null,
        public ?DateTimeInterface $date = null,
        public ?DateTimeInterface $dueDate = null,
        public ?string $currency = null,
        public ?string $subject = null,
        public ?string $paymentMethod = null,
        public ?string $paymentId = null,
        public ?string $projectCode = null,
        public ?string $remarks = null,
        public ?AttachedDocument $document = null,
    ) {
        Field::required('InvoiceLines', $lines);

        if (1 !== preg_match('/\S/', $contact->code ?? '')) {
            Field::required('Contact/ContactCode of Contact/FullName', $contact->fullName);
            Field::required('Contact/CountryCode', $contact->countryCode);
        }

        if ($process) {
            Field::required('Reference', $reference);
            Field::required('Date', $date);
        }
    }
}
