<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\UserInterface\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Yiggle\Hive\Shared\Application\Time\SiteClock;

/**
 * @internal
 */
final class TimeExtension extends AbstractExtension
{
    public function __construct(
        private readonly SiteClock $clock = new SiteClock(),
    ) {
    }

    #[\Override]
    public function getFilters(): array
    {
        return [
            new TwigFilter('hive_date', $this->date(...)),
            new TwigFilter('hive_datetime', $this->dateTime(...)),
        ];
    }

    public function date(\DateTimeImmutable $moment, ?string $locale = null): string
    {
        return $this->clock->dateText($moment, $locale ?? \Locale::getDefault());
    }

    public function dateTime(\DateTimeImmutable $moment, ?string $locale = null): string
    {
        return $this->clock->dateTimeText($moment, $locale ?? \Locale::getDefault());
    }
}
