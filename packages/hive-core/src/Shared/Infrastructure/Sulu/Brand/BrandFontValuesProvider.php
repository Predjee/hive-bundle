<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Sulu\Brand;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Shared\Application\Brand\ConfiguredBrand;
use Yiggle\Hive\Shared\Domain\Brand\BrandFont;

/**
 * The built-in fonts by a name an editor understands, the host's own by their family.
 *
 * @internal
 */
final readonly class BrandFontValuesProvider
{
    public function __construct(
        private ConfiguredBrand $configured,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * @return list<array{name: string, title: string}>
     */
    public function getValues(): array
    {
        $builtIn = array_keys(BrandFont::builtIn());

        return array_values(array_map(
            fn (BrandFont $font): array => [
                'name' => $font->name,
                'title' => \in_array($font->name, $builtIn, true)
                    ? $this->translator->trans('yiggle_hive.brand.fonts.' . $font->name, [], 'admin')
                    : $font->family,
            ],
            $this->configured->fonts(),
        ));
    }
}
