<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tax\Infrastructure\Tedb;

use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Yiggle\Hive\Tax\Application\Official\OfficialRateType;
use Yiggle\Hive\Tax\Application\Official\OfficialTaxRate;
use Yiggle\Hive\Tax\Application\Official\OfficialTaxRateSourceInterface;
use Yiggle\Hive\Tax\Application\Official\OfficialTaxRatesUnavailable;

/**
 * Posts the SOAP envelope with the HTTP client and reads the answer with DOM, so no SOAP extension is needed.
 * Exemptions and parking rates are not rates a shop charges, so they are not read.
 *
 * @internal
 */
final readonly class TedbTaxRateSource implements OfficialTaxRateSourceInterface
{
    // A fixed host: only member state codes and dates go into the request body.
    private const string URL = 'https://ec.europa.eu/taxation_customs/tedb/ws/';

    private const string ACTION = 'urn:ec.europa.eu:taxud:tedb:services:v1:VatRetrievalService/RetrieveVatRates';

    private const string SERVICE = 'urn:ec.europa.eu:taxud:tedb:services:v1:IVatRetrievalService';

    private const string TYPES = 'urn:ec.europa.eu:taxud:tedb:services:v1:IVatRetrievalService:types';

    private const float TIMEOUT = 5.0;

    public function __construct(
        private HttpClientInterface $httpClient,
    ) {
    }

    #[\Override]
    public function rates(array $countries, \DateTimeImmutable $from, \DateTimeImmutable $to): array
    {
        $rates = [];
        foreach ($countries as $country) {
            array_push($rates, ...self::parse($this->ask($country, $from, $to), $country));
        }

        return $rates;
    }

    /**
     * @return list<OfficialTaxRate>
     */
    public static function parse(string $xml, string $country): array
    {
        $xpath = new \DOMXPath(self::document($xml, $country));
        $xpath->registerNamespace('t', self::TYPES);
        $xpath->registerNamespace('s', self::SERVICE);
        $answer = $xpath->query('//s:retrieveVatRatesRespMsg');
        if ($answer === false || $answer->length !== 1) {
            throw new OfficialTaxRatesUnavailable(\sprintf('The Taxes in Europe Database answered no rates for %s.', $country));
        }

        $results = array_filter(iterator_to_array($xpath->query('//t:vatRateResults') ?: []), static fn (mixed $result): bool => $result instanceof \DOMElement);

        return array_values(array_filter(
            array_map(static fn (\DOMElement $result): ?OfficialTaxRate => self::rate($xpath, $result), $results),
            static fn (?OfficialTaxRate $rate): bool => $rate?->country === $country,
        ));
    }

    private function ask(string $country, \DateTimeImmutable $from, \DateTimeImmutable $to): string
    {
        if (preg_match('/^[A-Z]{2}$/', $country) !== 1) {
            throw new OfficialTaxRatesUnavailable(\sprintf('"%s" is not a member state code.', $country));
        }

        try {
            $response = $this->httpClient->request('POST', self::URL, [
                'headers' => [
                    'Content-Type' => 'text/xml; charset=utf-8',
                    'SOAPAction' => '"' . self::ACTION . '"',
                ],
                'body' => self::envelope($country, $from, $to),
                'timeout' => self::TIMEOUT,
                'max_duration' => self::TIMEOUT * 3,
            ]);
            $status = $response->getStatusCode();
            $body = $response->getContent(false);
        } catch (ExceptionInterface $exception) {
            throw new OfficialTaxRatesUnavailable(\sprintf('The Taxes in Europe Database could not be reached for %s.', $country), previous: $exception);
        }
        if ($status !== 200) {
            throw new OfficialTaxRatesUnavailable(\sprintf('The Taxes in Europe Database answered HTTP %d for %s.', $status, $country));
        }

        return $body;
    }

    private static function envelope(string $country, \DateTimeImmutable $from, \DateTimeImmutable $to): string
    {
        return \sprintf(
            '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:s="%s" xmlns:t="%s"><soapenv:Header/><soapenv:Body><s:retrieveVatRatesReqMsg><t:memberStates><t:isoCode>%s</t:isoCode></t:memberStates><t:from>%s</t:from><t:to>%s</t:to></s:retrieveVatRatesReqMsg></soapenv:Body></soapenv:Envelope>',
            self::SERVICE,
            self::TYPES,
            $country,
            $from->format('Y-m-d'),
            $to->format('Y-m-d'),
        );
    }

    /**
     * No network access and no entity expansion while reading what a remote service sent.
     *
     * @throws OfficialTaxRatesUnavailable
     */
    private static function document(string $xml, string $country): \DOMDocument
    {
        $document = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        try {
            $loaded = $xml !== '' && $document->loadXML($xml, \LIBXML_NONET | \LIBXML_NOCDATA);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
        if (! $loaded) {
            throw new OfficialTaxRatesUnavailable(\sprintf('The Taxes in Europe Database answered no XML for %s.', $country));
        }

        return $document;
    }

    private static function rate(\DOMXPath $xpath, \DOMElement $result): ?OfficialTaxRate
    {
        $text = static fn (string $path): string => trim((string) $xpath->evaluate('string(' . $path . ')', $result));
        $type = match ([$text('t:type'), $text('t:rate/t:type')]) {
            ['STANDARD', 'DEFAULT'] => OfficialRateType::Standard,
            ['REDUCED', 'REDUCED_RATE'], ['REDUCED', 'SUPER_REDUCED_RATE'] => OfficialRateType::Reduced,
            default => null,
        };
        $basisPoints = self::basisPoints($text('t:rate/t:value'));
        $since = \DateTimeImmutable::createFromFormat('!Y-m-d', substr($text('t:situationOn'), 0, 10));
        if ($type === null || $basisPoints === null || $since === false) {
            return null;
        }
        $category = $text('t:category/t:identifier');

        return new OfficialTaxRate($text('t:memberState'), $type, $basisPoints, $since, $category === '' ? null : $category);
    }

    /**
     * Without floating point.
     */
    private static function basisPoints(string $value): ?int
    {
        if (preg_match('/^(\d{1,3})(?:\.(\d{1,2})\d*)?$/', $value, $match) !== 1) {
            return null;
        }
        $basisPoints = (int) $match[1] * 100 + (int) str_pad($match[2] ?? '', 2, '0');

        return $basisPoints <= 10000 ? $basisPoints : null;
    }
}
