<?php

declare(strict_types=1);

namespace Qopli\NmbrsAccountingApi\Data;

use Qopli\NmbrsAccountingApi\Exceptions\NmbrsAccountingException;

/**
 * Regel van een inkoopfactuur. `lineAmount` is exclusief btw. `vatType` en `vatDescription`
 * komen uit de btw-instellingen van de administratie.
 */
final readonly class PurchaseInvoiceLine
{
    /**
     * @throws NmbrsAccountingException
     */
    public function __construct(
        public string $lineAmount,
        public int $vatType,
        public string $vatDescription,
        public ?string $vatPercentage = null,
        public ?string $glAccountCode = null,
        public ?string $description = null,
    ) {
        Field::required('LineVATDescription', $vatDescription);
        Field::decimal('LineAmount', $lineAmount);
        Field::decimal('LineVATPercentage', $vatPercentage);
    }
}
