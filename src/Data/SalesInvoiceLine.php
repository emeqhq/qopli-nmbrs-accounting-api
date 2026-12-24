<?php

declare(strict_types=1);

namespace Qopli\NmbrsAccountingApi\Data;

use Qopli\NmbrsAccountingApi\Exceptions\NmbrsAccountingException;

/**
 * Regel van een verkoopfactuur. Bedragen zijn decimale strings met een punt.
 */
final readonly class SalesInvoiceLine
{
    /**
     * @throws NmbrsAccountingException
     */
    public function __construct(
        public string $productDescription,
        public string $quantity,
        public string $salesPrice,
        public string $vatPercentage,
        public int $vatType,
        public bool $vatIncluded = false,
        public ?string $vatDescription = null,
        public ?string $glAccountCode = null,
        public ?string $description = null,
        public ?string $remarks = null,
        public ?string $lineAmount = null,
        public ?string $lineVatAmount = null,
    ) {
        Field::required('Product/Description', $productDescription);
        Field::decimal('ProductQuantity', $quantity, 4, 14);
        Field::decimal('SalesPrice', $salesPrice);
        Field::decimal('VATPercentage', $vatPercentage);
        Field::decimal('LineAmount', $lineAmount);
        Field::decimal('LineVATAmount', $lineVatAmount);
    }
}
