<?php

declare(strict_types=1);

namespace Qopli\NmbrsAccountingApi\Data;

use Qopli\NmbrsAccountingApi\Exceptions\NmbrsAccountingException;
use SensitiveParameter;

/**
 * Controles op factuurvelden. Een fout noemt het veld, nooit de waarde.
 *
 * @internal
 */
final class Field
{
    /**
     * @throws NmbrsAccountingException
     */
    public static function required(string $field, #[SensitiveParameter] mixed $value): void
    {
        if (null === $value || [] === $value || (is_string($value) && 1 !== preg_match('/\S/', $value))) {
            throw NmbrsAccountingException::invalidField($field, 'is verplicht');
        }
    }

    /**
     * @throws NmbrsAccountingException
     */
    public static function text(string $field, #[SensitiveParameter] string $value): void
    {
        if (0 !== preg_match('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', $value)) {
            throw NmbrsAccountingException::invalidField($field, 'bevat tekens die niet in XML mogen of is geen UTF-8');
        }
    }

    /**
     * @throws NmbrsAccountingException
     */
    public static function decimal(string $field, #[SensitiveParameter] ?string $value, int $decimals = 2, int $digits = 12): void
    {
        if (null === $value) {
            return;
        }

        if (1 !== preg_match("/^-?\\d+(\\.\\d{1,{$decimals}})?$/D", $value) || $digits < mb_strlen((string) preg_replace('/^-?0*|\./', '', $value))) {
            throw NmbrsAccountingException::invalidField($field, "moet een getal zijn met een punt, hoogstens {$decimals} decimalen en hoogstens {$digits} cijfers");
        }
    }
}
