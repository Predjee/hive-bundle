<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Template;

use Yiggle\Hive\Form\Application\Kind\StarterField;
use Yiggle\Hive\Form\Application\Kind\StarterPlacement;
use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Form\Domain\FieldType\FieldRole;

/**
 * People sign up for an event, a course or a membership.
 *
 * @internal
 */
final readonly class RegistrationTemplate implements FormTemplateInterface
{
    private const string LABEL = 'yiggle_hive.form.template.registration.';

    private const string WORDS = 'yiggle_hive.form.template.';

    #[\Override]
    public function key(): string
    {
        return 'form.registration';
    }

    #[\Override]
    public function position(): int
    {
        return 200;
    }

    #[\Override]
    public function label(): string
    {
        return self::LABEL . 'label';
    }

    #[\Override]
    public function description(): string
    {
        return self::LABEL . 'description';
    }

    #[\Override]
    public function icon(): string
    {
        return 'ticket';
    }

    #[\Override]
    public function steps(): array
    {
        return [
            'details' => self::WORDS . 'step.your_details',
            'extra' => self::WORDS . 'step.extra',
        ];
    }

    #[\Override]
    public function fields(): array
    {
        return [
            new StarterField('details', 'first_name', CoreFieldType::TEXT, self::WORDS . 'field.first_name', new StarterPlacement(true, 6), [
                'role' => FieldRole::FirstName->value,
            ]),
            new StarterField('details', 'last_name', CoreFieldType::TEXT, self::WORDS . 'field.last_name', new StarterPlacement(true, 6), [
                'role' => FieldRole::LastName->value,
            ]),
            new StarterField('details', 'email', CoreFieldType::EMAIL, self::WORDS . 'field.email', new StarterPlacement(true, 6)),
            new StarterField('details', 'phone', CoreFieldType::TEL, self::WORDS . 'field.phone', new StarterPlacement(width: 6)),
            new StarterField('extra', 'remarks', CoreFieldType::TEXTAREA, self::WORDS . 'field.remarks', new StarterPlacement()),
        ];
    }
}
