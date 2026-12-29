<?php

declare(strict_types=1);

namespace Qopli\NmbrsAccountingApi\Xml;

use DateTimeImmutable;
use DOMElement;
use Exception;
use Qopli\NmbrsAccountingApi\Exceptions\NmbrsAccountingException;
use SensitiveParameter;
use SensitiveParameterValue;

/**
 * Leest een element uit een antwoord. Zoekt op elementnaam zonder namespace, want de officiële
 * voorbeelden gebruiken de namespace verschillend. Een fout noemt het element, nooit de waarde.
 *
 * @internal
 */
final readonly class ResponseElement
{
    /** Afgeschermd, want `array_map` zet dit object in de trace van een exception. */
    private SensitiveParameterValue $element;

    private function __construct(
        #[SensitiveParameter]
        DOMElement $element,
        private string $operation,
    ) {
        $this->element = new SensitiveParameterValue($element);
    }

    /**
     * @throws NmbrsAccountingException
     */
    public static function find(#[SensitiveParameter] string $body, string $name, string $operation): self
    {
        $element = ResponseDocument::load($body)?->getElementsByTagNameNS('*', $name)->item(0);

        return $element instanceof DOMElement ? new self($element, $operation) : throw NmbrsAccountingException::unexpectedResponse($operation, "geen {$name}");
    }

    /**
     * De elementen in `<operatie>Result`. Een leeg resultaat geeft een lege lijst, een resultaat met
     * alleen andere inhoud een fout.
     *
     * @return list<self>
     *
     * @throws NmbrsAccountingException
     */
    public static function list(#[SensitiveParameter] string $body, string $operation, string $name): array
    {
        $result = self::find($body, "{$operation}Result", $operation);
        $items  = $result->all($name);

        if ([] === $items && 1 === preg_match('/\S/', $result->element()->textContent)) {
            throw NmbrsAccountingException::unexpectedResponse($operation, "wel inhoud, maar geen {$name}");
        }

        return $items;
    }

    /**
     * @return list<self>
     */
    public function all(string $name): array
    {
        $items = [];

        foreach ($this->element()->getElementsByTagNameNS('*', $name) as $item) {
            $items[] = new self($item, $this->operation);
        }

        return $items;
    }

    /**
     * De inhoud als één woord, zoals een sessie-id.
     *
     * @throws NmbrsAccountingException
     */
    public function token(): string
    {
        return 1 === preg_match('/^\s*(\S+)\s*$/D', $this->element()->textContent, $matches)
            ? $matches[1]
            : throw $this->unreadable((string) $this->element()->localName, 'leeg of onleesbaar');
    }

    /**
     * @throws NmbrsAccountingException
     */
    public function attribute(string $name): string
    {
        $value = $this->element()->getAttribute($name);

        return '' === $value ? throw $this->unreadable($name, 'leeg') : $value;
    }

    public function text(string $name): string
    {
        return $this->element()->getElementsByTagNameNS('*', $name)->item(0)->textContent ?? '';
    }

    /**
     * @throws NmbrsAccountingException
     */
    public function integer(string $name): int
    {
        $value = filter_var($this->text($name), FILTER_VALIDATE_INT);

        return false === $value ? throw $this->unreadable($name, 'geen getal') : $value;
    }

    /**
     * @throws NmbrsAccountingException
     */
    public function decimal(string $name): string
    {
        $value = $this->text($name);

        return is_numeric($value) ? $value : throw $this->unreadable($name, 'geen getal');
    }

    /**
     * @throws NmbrsAccountingException
     */
    public function boolean(string $name): bool
    {
        return match (mb_strtolower($this->text($name))) {
            'true', '1'  => true,
            'false', '0' => false,
            default      => throw $this->unreadable($name, 'geen boolean'),
        };
    }

    /**
     * @throws NmbrsAccountingException
     */
    public function date(string $name): ?DateTimeImmutable
    {
        $value = $this->text($name);

        try {
            return '' === $value ? null : new DateTimeImmutable($value);
        } catch (Exception) {
            throw $this->unreadable($name, 'geen datum');
        }
    }

    private function element(): DOMElement
    {
        return $this->element->getValue();
    }

    private function unreadable(string $name, string $reason): NmbrsAccountingException
    {
        return NmbrsAccountingException::unexpectedResponse($this->operation, "{$name} is {$reason}");
    }
}
