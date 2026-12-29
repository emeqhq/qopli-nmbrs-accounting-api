<?php

declare(strict_types=1);

namespace Qopli\NmbrsAccountingApi\Data;

use Qopli\NmbrsAccountingApi\Exceptions\NmbrsAccountingException;

/**
 * Regel van een inkoopfactuur. `lineAmount` is exclusief btw. `vatType` en `vatDescription`
 * komen uit de btw-instellingen van de administratie. Laat `vatDescription` weg bij type 18 (btw 0%):
 * met omschrijving weigert de leverancier dat type.
 */
final readonly class PurchaseInvoiceLine
{
    /**
     * @throws NmbrsAccountingException
     */
    public function __construct(
        public string $lineAmount,
        public int $vatType,
        public ?string $vatDescription = null,
        public ?string $vatPercentage = null,
        public ?string $glAccountCode = null,
        public ?string $description = null,
    ) {
        if (null !== $vatDescription) {
            Field::required('LineVATDescription', $vatDescription);
        }

        Field::decimal('LineAmount', $lineAmount);
        Field::decimal('LineVATPercentage', $vatPercentage);
    }
}
