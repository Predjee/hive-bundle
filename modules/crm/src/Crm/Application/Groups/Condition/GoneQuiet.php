<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Groups\Condition;

use Psr\Clock\ClockInterface;
use Yiggle\Hive\Crm\Application\Groups\ContactFactsInterface;
use Yiggle\Hive\Crm\Application\Groups\GroupConditionInterface;
use Yiggle\Hive\Crm\Application\Groups\GroupValues;
use Yiggle\Hive\Crm\Application\Merging\MergedContacts;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsSectionBuilder;

/**
 * Sent and bought nothing for a while, with none of their contacts.
 *
 * @internal
 */
final readonly class GoneQuiet implements GroupConditionInterface
{
    private const string MONTHS = 'groupQuietMonths';

    public function __construct(
        private ContactFactsInterface $facts,
        private MergedContacts $merged,
        private ClockInterface $clock,
    ) {
    }

    #[\Override]
    public static function key(): string
    {
        return 'crm.gone_quiet';
    }

    #[\Override]
    public static function payloadKeys(): array
    {
        return [self::MONTHS];
    }

    #[\Override]
    public function position(): int
    {
        return 300;
    }

    #[\Override]
    public function isAvailable(): bool
    {
        return true;
    }

    #[\Override]
    public function build(SettingsSectionBuilder $section): void
    {
        $section->title('yiggle_hive.crm.group.quiet.title');
        $section->number(self::MONTHS, 'yiggle_hive.crm.group.quiet.months')->colspan(6)->param('min', 1)->help('yiggle_hive.crm.group.quiet.info');
    }

    #[\Override]
    public function contactsThatMeet(array $values, ?array $among): ?array
    {
        $since = GroupValues::since($values[self::MONTHS] ?? null, $this->clock);
        if ($since === null) {
            return null;
        }
        $everybody = array_values(array_unique($this->merged->headsOf($this->facts->everybody($among))));

        return array_values(array_diff($everybody, $this->merged->headsOf($this->facts->whoWasHereSince($since, $among))));
    }
}
