<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Sulu\Rights;

use Yiggle\Hive\Shared\Application\Check\CheckResult;
use Yiggle\Hive\Shared\Application\Check\SetupCheckInterface;

/**
 * Whether anybody may open what is switched on: Sulu hides a menu nobody has a right on, without a word.
 *
 * @internal
 */
final readonly class EditorRightsCheck implements SetupCheckInterface
{
    private const string LABEL = 'Rights of editors';

    public function __construct(
        private HiveRights $rights,
    ) {
    }

    #[\Override]
    public function check(): array
    {
        if (! $this->rights->hasAdmin()) {
            return [CheckResult::skipped(self::LABEL, 'Run bin/adminconsole yiggle:hive:check to check them.')];
        }
        $missing = $this->rights->missing();

        return [$missing === []
            ? CheckResult::ok(self::LABEL, 'Every part is open to at least one user role.')
            : CheckResult::warning(self::LABEL, \sprintf('No user role may use %s, so those menus stay hidden: run bin/adminconsole %s, or tick them under Settings > User roles.', HiveRights::named($missing), GrantRightsCommand::NAME))];
    }
}
