<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Sulu\Metadata;

use Symfony\Component\Intl\Countries;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @internal
 */
final readonly class DeliveryCountryValuesProvider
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
        $names = Countries::getNames($this->translator->getLocale());

        return array_map(static fn (string $code, string $name): array => [
            'name' => $code,
            'title' => $name,
        ], array_keys($names), array_values($names));
    }
}
