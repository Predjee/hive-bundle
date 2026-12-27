<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Check;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Shared\Application\Check\CheckResult;
use Yiggle\Hive\Shared\Application\Check\SetupCheckInterface;

/**
 * The registered controllers only run when the host's bootstrap starts Stimulus; without that the forms lose their
 * conditions and checks and the catalogue its live lists, silently.
 *
 * @internal
 */
final readonly class StimulusStartCheck implements SetupCheckInterface
{
    private const string LABEL = 'Stimulus start';

    /**
     * Where symfony/stimulus-bundle's recipe starts the app, newest first.
     */
    private const array BOOTSTRAP_FILES = ['assets/stimulus_bootstrap.js', 'assets/bootstrap.js'];

    private const string START = 'startStimulusApp';

    public function __construct(
        #[Autowire(param: 'kernel.project_dir')]
        private string $projectDir,
    ) {
    }

    #[\Override]
    public function check(): array
    {
        $files = array_values(array_filter(self::BOOTSTRAP_FILES, fn (string $file): bool => is_file($this->projectDir . '/' . $file)));
        if ($files === []) {
            return [CheckResult::skipped(self::LABEL, 'No assets/stimulus_bootstrap.js; the controllers are started by your own build.')];
        }
        foreach ($files as $file) {
            if (str_contains((string) file_get_contents($this->projectDir . '/' . $file), self::START)) {
                return [CheckResult::ok(self::LABEL, \sprintf('%s starts the Stimulus app.', $file))];
            }
        }

        return [CheckResult::error(self::LABEL, \sprintf("%s does not start Stimulus, so no controller runs. Add: import { startStimulusApp } from '@symfony/stimulus-bundle'; const app = startStimulusApp();", $files[0]))];
    }
}
