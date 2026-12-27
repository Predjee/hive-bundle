<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\EInvoice\Ubl;

use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceLine;
use Yiggle\Hive\Shared\Domain\Money\Currency;

/**
 * One UBL 2.1 document being written: elements in the basic and aggregate component namespaces, amounts in its
 * currency.
 *
 * @internal
 */
final readonly class UblDocument
{
    private const string CBC = 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2';

    private const string CAC = 'urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2';

    private const int PRICE_EXTRA_DECIMALS = 4;

    private const string NOT_XML_CHARACTERS = '/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u';

    public \DOMDocument $dom;

    public \DOMElement $root;

    private Currency $currency;

    public function __construct(string $rootName, string $currency)
    {
        $this->dom = new \DOMDocument('1.0', 'UTF-8');
        $this->dom->formatOutput = true;
        $this->root = $this->dom->createElementNS('urn:oasis:names:specification:ubl:schema:xsd:' . $rootName . '-2', $rootName);
        $this->root->setAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:cac', self::CAC);
        $this->root->setAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:cbc', self::CBC);
        $this->dom->appendChild($this->root);
        $this->currency = Currency::of($currency);
    }

    /**
     * @param array<string, string> $attributes
     */
    public function value(\DOMElement $parent, string $name, string $value, array $attributes = []): \DOMElement
    {
        $element = $this->dom->createElementNS(self::CBC, 'cbc:' . $name);
        $element->appendChild($this->dom->createTextNode(self::xmlText($value)));
        foreach ($attributes as $attribute => $attributeValue) {
            $element->setAttribute($attribute, $attributeValue);
        }
        $parent->appendChild($element);

        return $element;
    }

    /**
     * Writes nothing for an empty value.
     */
    public function optional(\DOMElement $parent, string $name, ?string $value): void
    {
        if ($value !== null && trim($value) !== '') {
            $this->value($parent, $name, trim($value));
        }
    }

    public function group(\DOMElement $parent, string $name): \DOMElement
    {
        $element = $this->dom->createElementNS(self::CAC, 'cac:' . $name);
        $parent->appendChild($element);

        return $element;
    }

    public function amount(\DOMElement $parent, string $name, int $minor): void
    {
        $this->value($parent, $name, $this->currency->toDecimal($minor), [
            'currencyID' => $this->currency->code,
        ]);
    }

    /**
     * The line's net price, with a few decimals more than the currency so quantity times price stays the line amount.
     */
    public function price(\DOMElement $parent, EInvoiceLine $line): void
    {
        $scaledMinor = $line->netPriceMinor(self::PRICE_EXTRA_DECIMALS);
        $decimals = $this->currency->fractionDigits + self::PRICE_EXTRA_DECIMALS;
        $digits = str_pad((string) $scaledMinor, $decimals + 1, '0', \STR_PAD_LEFT);
        $fraction = rtrim(substr($digits, -$decimals), '0');
        $this->value($parent, 'PriceAmount', substr($digits, 0, -$decimals) . ($fraction === '' ? '' : '.' . $fraction), [
            'currencyID' => $this->currency->code,
        ]);
    }

    public function date(\DOMElement $parent, string $name, \DateTimeImmutable $date): void
    {
        $this->value($parent, $name, $date->format('Y-m-d'));
    }

    /**
     * A buyer's details come from a form: DOM escapes markup but writes control characters as they are, and one of
     * those makes the whole document unreadable.
     */
    private static function xmlText(string $value): string
    {
        return (string) preg_replace(self::NOT_XML_CHARACTERS, '', mb_scrub($value, 'UTF-8'));
    }

    public function xml(): string
    {
        return (string) $this->dom->saveXML();
    }
}
