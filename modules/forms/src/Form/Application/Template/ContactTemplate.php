<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Template;

use Yiggle\Hive\Form\Application\Kind\StarterField;
use Yiggle\Hive\Form\Application\Kind\StarterPlacement;
use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Form\Domain\FieldType\FieldRole;

/**
 * Somebody asks a question.
 *
 * @internal
 */
final readonly class ContactTemplate implements FormTemplateInterface
{
    private const string LABEL = 'yiggle_hive.form.template.contact.';

    private const string WORDS = 'yiggle_hive.form.template.';

    #[\Override]
    public function key(): string
    {
        return 'form.contact';
    }

    #[\Override]
    public function position(): int
    {
        return 100;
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
        return 'mail';
    }

    #[\Override]
    public function steps(): array
    {
        return [
            'contact' => self::WORDS . 'step.contact',
        ];
    }

    #[\Override]
    public function fields(): array
    {
        return [
            new StarterField('contact', 'first_name', CoreFieldType::TEXT, self::WORDS . 'field.first_name', new StarterPlacement(true, 6), [
                'role' => FieldRole::FirstName->value,
            ]),
            new StarterField('contact', 'last_name', CoreFieldType::TEXT, self::WORDS . 'field.last_name', new StarterPlacement(true, 6), [
                'role' => FieldRole::LastName->value,
            ]),
            new StarterField('contact', 'email', CoreFieldType::EMAIL, self::WORDS . 'field.email', new StarterPlacement(true, 6)),
            new StarterField('contact', 'phone', CoreFieldType::TEL, self::WORDS . 'field.phone', new StarterPlacement(width: 6)),
            new StarterField('contact', 'message', CoreFieldType::TEXTAREA, self::WORDS . 'field.message', new StarterPlacement(true)),
        ];
    }
}
