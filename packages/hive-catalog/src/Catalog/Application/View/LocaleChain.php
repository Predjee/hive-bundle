<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\View;

use Yiggle\Hive\Catalog\Application\Admin\ContentLocalesInterface;

/**
 * Where a missing translatable value is looked for: the locale itself, its language (`de` for `de_at`), then the
 * site's default locale.
 *
 * @internal
 */
final readonly class LocaleChain
{
    public function __construct(
        private ContentLocalesInterface $locales,
    ) {
    }

    /**
     * @return non-empty-list<string>
     */
    public function of(string $locale): array
    {
        $known = $this->locales->all();
        $chain = [$locale];
        $language = strtok($locale, '_-');
        if (\is_string($language) && $language !== $locale && \in_array($language, $known, true)) {
            $chain[] = $language;
        }
        $chain[] = $known[0];

        return array_values(array_unique($chain));
    }
}
