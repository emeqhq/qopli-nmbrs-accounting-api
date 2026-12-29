<?php

declare(strict_types=1);

namespace Qopli\NmbrsAccountingApi\Data;

/**
 * Grootboekrekening. Een verkoopregel op een uitgeschakelde rekening komt bij de service stil op een standaardrekening.
 */
final readonly class GlAccount
{
    public function __construct(
        public string $code,
        public int $type,
        public int $subtype,
        public bool $enabled,
        public string $description,
    ) {
    }
}
