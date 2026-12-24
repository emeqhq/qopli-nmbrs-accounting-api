<?php

declare(strict_types=1);

namespace Qopli\NmbrsAccountingApi\Xml;

use DOMDocument;
use DOMElement;
use Qopli\NmbrsAccountingApi\Data\Contact;
use Qopli\NmbrsAccountingApi\Data\Field;
use Qopli\NmbrsAccountingApi\Exceptions\NmbrsAccountingException;
use SensitiveParameter;

/**
 * Schrijft elementen in de namespace van het factuurdocument. De aanroeper bepaalt de volgorde,
 * want beide schema's zijn een `xs:sequence`.
 */
final readonly class InvoiceWriter
{
    public DOMDocument $document;

    public DOMElement $root;

    public function __construct(
        private string $namespace,
        string $rootName,
    ) {
        $this->document = new DOMDocument('1.0', 'UTF-8');
        $this->root     = $this->document->createElementNS($namespace, $rootName);
        $this->document->appendChild($this->root);
        $this->root->setAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:xsi', 'http://www.w3.org/2001/XMLSchema-instance');
    }

    public function child(DOMElement $parent, string $name): DOMElement
    {
        $element = $this->document->createElementNS($this->namespace, $name);
        $parent->appendChild($element);

        return $element;
    }

    /**
     * Slaat lege waarden over: het schema weigert een leeg `Reference` of `Subject`.
     *
     * @param  array<string, string|null>  $values
     *
     * @throws NmbrsAccountingException
     */
    public function values(DOMElement $parent, #[SensitiveParameter] array $values): void
    {
        foreach ($values as $name => $value) {
            if (null === $value || '' === $value) {
                continue;
            }

            Field::text($name, $value);
            $this->child($parent, $name)->appendChild($this->document->createTextNode($value));
        }
    }

    public function contact(DOMElement $invoice, #[SensitiveParameter] Contact $contact): void
    {
        $this->values($this->child($invoice, 'Contact'), [
            'ContactCode'   => $contact->code,
            'FullName'      => $contact->fullName,
            'CountryCode'   => $contact->countryCode,
            'City'          => $contact->city,
            'Zipcode'       => $contact->zipcode,
            'AddressLine_1' => $contact->addressLine1,
            'AddressLine_2' => $contact->addressLine2,
            'EmailAddress'  => $contact->emailAddress,
            'CoCNumber'     => $contact->cocNumber,
            'VATNumber'     => $contact->vatNumber,
            'ContactType'   => $contact->type?->value,
            'BankAccount'   => $contact->bankAccount,
            'BIC'           => $contact->bic,
        ]);
    }
}
