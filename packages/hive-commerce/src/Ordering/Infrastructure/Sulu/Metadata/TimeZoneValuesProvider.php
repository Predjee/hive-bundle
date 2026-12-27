<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Infrastructure\Sulu\Metadata;

use Symfony\Component\Intl\Timezones;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @internal
 */
final readonly class TimeZoneValuesProvider
{
    public function __construct(
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * @return list<array{name: string, title: string}>
     */
    public function getValues(): array
    {
        $names = Timezones::getNames($this->translator->getLocale());
        $values = [];
        foreach (array_intersect_key($names, array_flip(\DateTimeZone::listIdentifiers())) as $zone => $name) {
            $values[] = [
                'name' => $zone,
                'title' => $name,
            ];
        }

        return $values;
    }
}
