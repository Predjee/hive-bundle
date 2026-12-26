<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Brand;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Something the house style also dresses, so its preview shows it.
 *
 * @internal
 */
#[AutoconfigureTag]
interface BrandPreviewPartInterface
{
    /**
     * The name the preview knows it by.
     */
    public function part(): string;
}
