<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Website;

/**
 * RSS with Google's fields, which the others read too.
 *
 * @internal
 */
final readonly class FeedXml
{
    private const string NAMESPACE = 'http://base.google.com/ns/1.0';

    /**
     * @param iterable<array<string, string>> $items
     */
    public function of(iterable $items, string $title, string $site): string
    {
        $xml = new \XMLWriter();
        $xml->openMemory();
        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElement('rss');
        $xml->writeAttribute('version', '2.0');
        $xml->writeAttribute('xmlns:g', self::NAMESPACE);
        $xml->startElement('channel');
        $xml->writeElement('title', self::clean($title));
        $xml->writeElement('link', $site);
        $xml->writeElement('description', self::clean($title));
        foreach ($items as $fields) {
            $xml->startElement('item');
            foreach ($fields as $name => $value) {
                $xml->writeElement('g:' . $name, self::clean($value));
            }
            $xml->endElement();
        }
        $xml->endDocument();

        return $xml->outputMemory();
    }

    /**
     * Characters XML cannot hold make a whole feed unreadable.
     */
    private static function clean(string $text): string
    {
        return (string) preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', mb_scrub($text));
    }
}
