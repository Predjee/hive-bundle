<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Groups\Condition;

use Yiggle\Hive\Crm\Application\Groups\GroupConditionInterface;
use Yiggle\Hive\Crm\Application\Groups\GroupValues;
use Yiggle\Hive\Crm\Application\People\LabelledPeopleInterface;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsSectionBuilder;

/**
 * An editor gave them one of the labels.
 *
 * @internal
 */
final readonly class HasLabel implements GroupConditionInterface
{
    private const string LABELS = 'groupLabels';

    public function __construct(
        private ?LabelledPeopleInterface $people = null,
    ) {
    }

    #[\Override]
    public static function key(): string
    {
        return 'crm.has_label';
    }

    #[\Override]
    public static function payloadKeys(): array
    {
        return [self::LABELS];
    }

    #[\Override]
    public function position(): int
    {
        return 350;
    }

    #[\Override]
    public function isAvailable(): bool
    {
        return $this->people !== null;
    }

    #[\Override]
    public function build(SettingsSectionBuilder $section): void
    {
        $section->title('yiggle_hive.crm.group.label.title');
        $section->field(self::LABELS, 'tag_selection', 'yiggle_hive.crm.group.label.labels')->help('yiggle_hive.crm.group.label.info');
    }

    #[\Override]
    public function contactsThatMeet(array $values, ?array $among): ?array
    {
        $labels = GroupValues::ids($values[self::LABELS] ?? null);

        return $labels === [] || $this->people === null ? null : $this->people->withLabel($labels);
    }
}
