<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Groups\Condition;

use Yiggle\Hive\Crm\Application\Groups\ContactFactsInterface;
use Yiggle\Hive\Crm\Application\Groups\GroupConditionInterface;
use Yiggle\Hive\Crm\Application\Groups\GroupValues;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsSectionBuilder;

/**
 * Sent one of the chosen forms.
 *
 * @internal
 */
final readonly class SentForm implements GroupConditionInterface
{
    private const string FORMS = 'groupForms';

    public function __construct(
        private ContactFactsInterface $facts,
    ) {
    }

    #[\Override]
    public static function key(): string
    {
        return 'crm.sent_form';
    }

    #[\Override]
    public static function payloadKeys(): array
    {
        return [self::FORMS];
    }

    #[\Override]
    public function position(): int
    {
        return 100;
    }

    #[\Override]
    public function isAvailable(): bool
    {
        return true;
    }

    #[\Override]
    public function build(SettingsSectionBuilder $section): void
    {
        $section->title('yiggle_hive.crm.group.sent.title');
        $section->field(self::FORMS, 'hive_form_selection', 'yiggle_hive.crm.group.sent.forms')->help('yiggle_hive.crm.group.sent.info')
            ->paramList('request_parameters', [
                'editable' => 'true',
            ]);
    }

    #[\Override]
    public function contactsThatMeet(array $values, ?array $among): ?array
    {
        $forms = GroupValues::ids($values[self::FORMS] ?? null);

        return $forms === [] ? null : $this->facts->whoSent($forms, $among);
    }
}
