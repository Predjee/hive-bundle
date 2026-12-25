<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Groups\Condition;

use Yiggle\Hive\Crm\Application\Consent\MailConsents;
use Yiggle\Hive\Crm\Application\Groups\GroupConditionInterface;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsSectionBuilder;

/**
 * Said yes to mailings and did not take it back.
 *
 * @internal
 */
final readonly class MayBeMailed implements GroupConditionInterface
{
    private const string ONLY = 'groupMayBeMailed';

    public function __construct(
        private MailConsents $consents,
    ) {
    }

    #[\Override]
    public static function key(): string
    {
        return 'crm.may_be_mailed';
    }

    #[\Override]
    public static function payloadKeys(): array
    {
        return [self::ONLY];
    }

    #[\Override]
    public function position(): int
    {
        return 400;
    }

    #[\Override]
    public function isAvailable(): bool
    {
        return true;
    }

    #[\Override]
    public function build(SettingsSectionBuilder $section): void
    {
        $section->title('yiggle_hive.crm.group.mailed.title');
        $section->switch(self::ONLY, 'yiggle_hive.crm.group.mailed.only')->help('yiggle_hive.crm.group.mailed.info');
    }

    #[\Override]
    public function contactsThatMeet(array $values, ?array $among): ?array
    {
        return ($values[self::ONLY] ?? false) === true ? $this->consents->whoMayBeMailed($among) : null;
    }
}
