<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Theme;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * The element keys a context's templates use with `hive_class()`, and the hook classes each key always has. A project
 * adds its own classes per key in `yiggle_hive.theme.classes`.
 *
 * @internal
 */
#[AutoconfigureTag(self::TAG)]
interface ThemeHooksInterface
{
    public const string TAG = 'yiggle_hive.theme_hooks';

    /**
     * @return array<string, string> hook classes by element key
     */
    public function hooks(): array;
}
