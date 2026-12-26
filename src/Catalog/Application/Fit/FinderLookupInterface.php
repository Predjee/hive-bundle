<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Fit;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Another way for a visitor to say which one they have, beside the questions: a licence plate, a serial number, a chassis
 * number. Every service that implements it gets a text field in the finder of its property.
 *
 * @api
 */
#[AutoconfigureTag]
interface FinderLookupInterface
{
    /**
     * Lowercase letters, digits and underscores; it is in the address of the page.
     */
    public static function key(): string;

    /**
     * The code of the property that says what products fit, such as `fits`.
     */
    public function property(): string;

    /**
     * What the field asks for, in the visitor's language.
     */
    public function label(string $locale): string;

    /**
     * Asked again for the same text on every step, so keep the answer of another system for a while. Null when the text says
     * nothing; the questions are then still there.
     */
    public function find(string $text, string $locale): ?FoundByLookup;
}
