<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Check;

use Yiggle\Hive\Shared\Application\Check\CheckResult;
use Yiggle\Hive\Shared\Application\Check\SetupCheckInterface;
use Yiggle\Hive\Shared\Infrastructure\Template\BundleTemplates;
use Yiggle\Hive\Shared\Infrastructure\Template\SiteTemplates;
use Yiggle\Hive\Shared\Infrastructure\Template\TemplateOverride;
use Yiggle\Hive\Shared\Infrastructure\Template\TemplateSource;

/**
 * After an update: which of the site's templates replace something that changed, or that is gone.
 *
 * @internal
 */
final readonly class TemplateOverridesCheck implements SetupCheckInterface
{
    private const string LABEL = 'Template overrides';

    public function __construct(
        private BundleTemplates $originals,
        private SiteTemplates $overrides,
    ) {
    }

    #[\Override]
    public function check(): array
    {
        $overrides = $this->overrides->all();
        if ($overrides === []) {
            return [CheckResult::ok(self::LABEL, 'No template is overridden. Start one with bin/console yiggle:hive:template.')];
        }
        $warnings = array_merge(...array_map($this->warnings(...), $overrides));
        if ($warnings !== []) {
            return $warnings;
        }
        $unmarked = \count(array_filter($overrides, static fn (TemplateOverride $override): bool => $override->marks === []));

        return [CheckResult::ok(self::LABEL, \sprintf('%d overridden, and no original changed since.', \count($overrides))
            . ($unmarked === 0 ? '' : \sprintf(' %d made by hand cannot be compared; bin/console yiggle:hive:template <name> --accept starts comparing one.', $unmarked)))];
    }

    /**
     * @return list<CheckResult>
     */
    private function warnings(TemplateOverride $override): array
    {
        $original = $this->originals->find($override->name);
        if ($original === null) {
            return [CheckResult::warning(self::LABEL, \sprintf('"%s" replaces nothing: the bundle has no such template.', $override->name))];
        }
        $warnings = [];
        $unknown = $override->unknownBlocks($original);
        if ($unknown !== []) {
            $warnings[] = CheckResult::warning(self::LABEL, \sprintf('"%s" fills blocks the original does not have: %s.', $override->name, implode(', ', $unknown)));
        }
        $outdated = $override->outdatedParts($original);
        if ($outdated !== []) {
            $warnings[] = CheckResult::warning(self::LABEL, \sprintf(
                'The original of "%s" changed since you overrode it%s. Compare them, then run bin/console yiggle:hive:template %1$s --accept.',
                $override->name,
                $outdated === [TemplateSource::WHOLE] ? '' : ' (' . implode(', ', $outdated) . ')',
            ));
        }

        return $warnings;
    }
}
