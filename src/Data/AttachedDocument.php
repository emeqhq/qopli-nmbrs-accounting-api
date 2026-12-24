<?php

declare(strict_types=1);

namespace Qopli\NmbrsAccountingApi\Data;

use Qopli\NmbrsAccountingApi\Exceptions\NmbrsAccountingException;
use SensitiveParameter;
use SensitiveParameterValue;

/**
 * Bestand bij een factuur. `contents` zijn de ruwe bytes; de SDK codeert ze naar base64.
 */
final readonly class AttachedDocument
{
    private SensitiveParameterValue $contents;

    /**
     * @throws NmbrsAccountingException
     */
    public function __construct(
        public string $fileName,
        #[SensitiveParameter]
        string $contents,
    ) {
        Field::required('DocumentFileName', $fileName);
        Field::required('DocumentBase64', $contents);

        $this->contents = new SensitiveParameterValue($contents);
    }

    public function base64(): string
    {
        return base64_encode($this->contents->getValue());
    }
}
