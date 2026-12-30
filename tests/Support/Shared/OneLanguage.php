<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Shared;

use Yiggle\Hive\Shared\Application\Locale\SiteLocalesInterface;

final readonly class OneLanguage implements SiteLocalesInterface
{
    public function __construct(
        private string $locale = 'en',
    ) {
    }

    #[\Override]
    public function asWritten(string $locale): string
    {
        return $locale;
    }

    #[\Override]
    public function default(): string
    {
        return $this->locale;
    }
}
