<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Check;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Shared\Application\Brand\ConfiguredBrand;
use Yiggle\Hive\Shared\Application\Check\CheckResult;
use Yiggle\Hive\Shared\Application\Check\SetupCheckInterface;

/**
 * A missing font file is no error the configuration can catch: the form then shows its fallback and the invoice
 * fails to register the font.
 *
 * @internal
 */
final readonly class BrandFontsCheck implements SetupCheckInterface
{
    private const string LABEL = 'Brand fonts';

    public function __construct(
        private ConfiguredBrand $brand,
        #[Autowire(param: 'kernel.project_dir')]
        private string $projectDir,
    ) {
    }

    #[\Override]
    public function check(): array
    {
        $files = [];
        foreach ($this->brand->fonts() as $font) {
            $files = [...$files, ...$font->files()];
        }
        if ($files === []) {
            return [CheckResult::skipped(self::LABEL, 'No font of your own is configured under yiggle_hive.brand.fonts.')];
        }

        $missing = array_values(array_filter($files, fn (string $file): bool => ! is_file($this->projectDir . '/public' . $file)));
        if ($missing !== []) {
            return [CheckResult::error(self::LABEL, \sprintf('Not found under public/: %s. Add the files or fix their paths under yiggle_hive.brand.fonts.', implode(', ', $missing)))];
        }

        return [CheckResult::ok(self::LABEL, \sprintf('%d font files found under public/.', \count($files)))];
    }
}
