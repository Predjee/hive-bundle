<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Check;

use Yiggle\Hive\Shared\Application\Check\CheckResult;
use Yiggle\Hive\Shared\Application\Check\SetupCheckInterface;

/**
 * The website and the command line often have a `php.ini` each. When only one knows the time zone, the queue writes that a
 * mail left an hour before the order came in.
 *
 * @internal
 */
final readonly class TimeZoneCheck implements SetupCheckInterface
{
    private const string LABEL = 'Time zone';

    public function __construct(
        private ?string $zone = null,
    ) {
    }

    #[\Override]
    public function check(): array
    {
        $zone = $this->zone ?? (string) \ini_get('date.timezone');

        return [$zone !== ''
            ? CheckResult::ok(self::LABEL, \sprintf('The command line works in %s. The website needs the same date.timezone.', $zone))
            : CheckResult::warning(self::LABEL, \sprintf('PHP on the command line has no date.timezone, so what the queue does is noted in UTC. Set it in %s to that of the website.', php_ini_loaded_file() ?: 'php.ini'))];
    }
}
