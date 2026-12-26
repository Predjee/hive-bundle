<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Infrastructure\Sulu\Settings;

use Symfony\Component\Intl\Currencies;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Shared\Application\Money\SiteCurrency;

/**
 * Every currency people pay with today, the one of the site first.
 *
 * @internal
 */
final readonly class CurrencyValuesProvider
{
    public function __construct(
        private TranslatorInterface $translator,
        private SiteCurrency $site,
    ) {
    }

    /**
     * @return list<array{name: string, title: string}>
     */
    public function getValues(): array
    {
        $names = Currencies::getNames($this->translator->getLocale());
        $own = $this->site->currency->code;
        $others = array_filter(array_keys($names), static fn (string $code): bool => $code !== $own && Currencies::isValidInAnyCountry($code));

        return array_map(static fn (string $code): array => [
            'name' => $code,
            'title' => \sprintf('%s (%s)', $names[$code] ?? $code, $code),
        ], [$own, ...array_values($others)]);
    }
}
