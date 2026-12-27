<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Check;

use Yiggle\Hive\Shared\Application\Brand\BrandResolver;
use Yiggle\Hive\Shared\Application\Check\CheckResult;
use Yiggle\Hive\Shared\Application\Check\SetupCheckInterface;
use Yiggle\Hive\Shared\Domain\Brand\BrandChannel;
use Yiggle\Hive\Shared\Domain\Brand\BrandColor;
use Yiggle\Hive\Shared\Domain\Brand\BrandColorRole;
use Yiggle\Hive\Shared\Domain\Brand\BrandColors;
use Yiggle\Hive\Shared\Domain\Brand\BrandContext;

/**
 * Colours that match the brand and cannot be read leave part of the visitors out, and in the EU a webshop has to be readable for them.
 *
 * @internal
 */
final readonly class BrandContrastCheck implements SetupCheckInterface
{
    private const string LABEL = 'Brand colours';

    public function __construct(
        private BrandResolver $brands,
    ) {
    }

    #[\Override]
    public function check(): array
    {
        $colors = $this->brands->resolve(new BrandContext(BrandChannel::Shop))->colors;
        $hard = array_values(array_filter(array_map(static fn (array $pair): ?string => self::hardToRead($colors, ...$pair), [
            [BrandColorRole::OnPrimary, BrandColorRole::Primary],
            [BrandColorRole::PrimaryText, BrandColorRole::Surface],
            [BrandColorRole::Text, BrandColorRole::Surface],
            [BrandColorRole::Text, BrandColorRole::Background],
            [BrandColorRole::Muted, BrandColorRole::Surface],
            [BrandColorRole::Danger, BrandColorRole::Surface],
        ])));

        return [$hard === []
            ? CheckResult::ok(self::LABEL, 'Every text can be read on its background.')
            : CheckResult::warning(self::LABEL, \sprintf('Hard to read, below the contrast of %s that WCAG 2.2 AA asks: %s. Choose a darker or lighter colour under yiggle_hive.brand.colors or in the house style.', BrandColor::READABLE, implode(', ', $hard)))];
    }

    private static function hardToRead(BrandColors $colors, BrandColorRole $text, BrandColorRole $ground): ?string
    {
        $contrast = $colors->get($text)->contrastAgainst($colors->get($ground));

        return $contrast >= BrandColor::READABLE ? null : \sprintf('%s on %s (%.1f)', $text->value, $ground->value, $contrast);
    }
}
