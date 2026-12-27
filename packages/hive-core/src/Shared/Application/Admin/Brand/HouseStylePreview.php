<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Admin\Brand;

use Yiggle\Hive\Shared\Application\Brand\BrandResolver;
use Yiggle\Hive\Shared\Application\Brand\ConfiguredBrand;
use Yiggle\Hive\Shared\Domain\Brand\BrandChannel;
use Yiggle\Hive\Shared\Domain\Brand\BrandColorRole;
use Yiggle\Hive\Shared\Domain\Brand\BrandContext;
use Yiggle\Hive\Shared\Domain\Brand\BrandFont;
use Yiggle\Hive\Shared\Domain\Brand\BrandRadius;

/**
 * What the screen's preview needs besides the fields: the value an empty field falls back to, under the field's own
 * name, and the font stack of every font on offer.
 *
 * @phpstan-type Preview array{beneath: array<string, string|int>, fonts: array<string, string>}
 * @internal
 */
final readonly class HouseStylePreview
{
    public function __construct(
        private BrandResolver $resolver,
        private ConfiguredBrand $configured,
    ) {
    }

    /**
     * @return Preview
     */
    public function data(): array
    {
        $brand = $this->resolver->beneathTheHouseStyle(new BrandContext(BrandChannel::Form));
        $beneath = [
            HouseStyleFields::BODY_FONT => $brand->typography->body->name,
            HouseStyleFields::HEADING_FONT => $brand->typography->heading->name,
        ];
        foreach (BrandColorRole::cases() as $role) {
            $beneath[HouseStyleFields::colorField($role)] = $brand->colors->get($role)->hex;
        }
        foreach (BrandRadius::cases() as $radius) {
            $beneath[HouseStyleFields::radiusField($radius)] = $brand->radii->get($radius);
        }

        return [
            'beneath' => $beneath,
            'fonts' => array_map(static fn (BrandFont $font): string => $font->stack(), $this->configured->fonts()),
        ];
    }
}
