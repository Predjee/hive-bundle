<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Brand;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Yiggle\Hive\Shared\Domain\Brand\BrandContext;
use Yiggle\Hive\Shared\Domain\Brand\BrandOverrides;

/**
 * A host's own source of the brand, e.g. its design system or a brand per webspace. Providers run after the bundle
 * configuration and before what editors set, a higher tag priority (#[AsTaggedItem]) wins.
 *
 * @api
 */
#[AutoconfigureTag(self::TAG)]
interface BrandProviderInterface
{
    public const string TAG = 'yiggle_hive.brand_provider';

    public function overrides(BrandContext $context): BrandOverrides;
}
