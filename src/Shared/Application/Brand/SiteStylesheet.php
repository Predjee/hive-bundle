<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Brand;

use Yiggle\Hive\Shared\Domain\Brand\BrandChannel;
use Yiggle\Hive\Shared\Domain\Brand\BrandContext;

/**
 * The house style for the bundle's own pages, such as the catalogue and the account, as a stylesheet scoped to `data-hive-brand="site"`.
 *
 * @internal
 */
final readonly class SiteStylesheet
{
    public const string SCOPE = 'site';

    public function __construct(
        private BrandResolver $brands,
    ) {
    }

    /**
     * @return array{version: string, css: string}|null null when the house style changes nothing
     */
    public function current(): ?array
    {
        return BrandStylesheet::of($this->brands->resolve(new BrandContext(BrandChannel::Shop)), self::SCOPE);
    }
}
