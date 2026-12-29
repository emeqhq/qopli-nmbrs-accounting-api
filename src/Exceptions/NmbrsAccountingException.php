<?php

declare(strict_types=1);

namespace Qopli\NmbrsAccountingApi\Exceptions;

use RuntimeException;
use Saloon\Exceptions\Request\FatalRequestException;
use SensitiveParameter;

/**
 * Elke fout uit deze SDK. Draagt nooit een sleutel, het sessie-id, de request-body of het document.
 * `faultString` is tekst van de service en kan een factuurveld herhalen: log hem niet zomaar.
 */
final class NmbrsAccountingException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly ?int $status = null,
        public readonly ?string $faultString = null,
    ) {
        parent::__construct($message);
    }

    public static function invalidField(string $field, string $reason): self
    {
        return new self("{$field} {$reason}; er is niets verstuurd.");
    }

    public static function unexpectedResponse(string $operation, string $reason): self
    {
        return new self("Nmbrs Accounting gaf een onverwacht antwoord op {$operation}: {$reason}.");
    }

    public static function refused(string $operation, int $status, ?string $faultString): self
    {
        $kind = null === $faultString ? 'geen SOAP-fout' : 'een SOAP-fout, zie faultString';

        return new self("Nmbrs Accounting weigerde {$operation} met HTTP {$status} en {$kind}.", $status, $faultString);
    }

    /**
     * De oorspronkelijke fout gaat bewust niet mee als `previous`: die bevat de hele request.
     */
    public static function unreachable(string $operation, #[SensitiveParameter] FatalRequestException $cause): self
    {
        preg_match('/^cURL error (\d+)/', $cause->getMessage(), $matches);

        return new self(sprintf('Geen antwoord van Nmbrs Accounting op %s (cURL-fout %s). Of de aanroep is verwerkt is onbekend.', $operation, $matches[1] ?? 'onbekend'));
    }
}
