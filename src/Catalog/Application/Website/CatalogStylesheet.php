<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Website;

use Yiggle\Hive\Shared\Application\Brand\BrandResolver;
use Yiggle\Hive\Shared\Application\Brand\BrandStylesheet;
use Yiggle\Hive\Shared\Domain\Brand\BrandChannel;
use Yiggle\Hive\Shared\Domain\Brand\BrandContext;

/**
 * The house style for the catalogue's pages, as a stylesheet scoped to `data-hive-brand="catalog"`.
 *
 * @internal
 */
final readonly class CatalogStylesheet
{
    public const string SCOPE = 'catalog';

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
