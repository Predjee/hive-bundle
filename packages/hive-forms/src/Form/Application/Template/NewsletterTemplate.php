<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Template;

use Yiggle\Hive\Form\Application\Kind\StarterField;
use Yiggle\Hive\Form\Application\Kind\StarterPlacement;
use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Form\Domain\FieldType\FieldRole;

/**
 * Somebody wants to hear from you, and says so.
 *
 * @internal
 */
final readonly class NewsletterTemplate implements FormTemplateInterface
{
    private const string LABEL = 'yiggle_hive.form.template.newsletter.';

    private const string WORDS = 'yiggle_hive.form.template.';

    #[\Override]
    public function key(): string
    {
        return 'form.newsletter';
    }

    #[\Override]
    public function position(): int
    {
        return 400;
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
        return 'inbox';
    }

    #[\Override]
    public function steps(): array
    {
        return [
            'newsletter' => self::WORDS . 'step.newsletter',
        ];
    }

    #[\Override]
    public function fields(): array
    {
        return [
            new StarterField('newsletter', 'first_name', CoreFieldType::TEXT, self::WORDS . 'field.first_name', new StarterPlacement(width: 6), [
                'role' => FieldRole::FirstName->value,
            ]),
            new StarterField('newsletter', 'email', CoreFieldType::EMAIL, self::WORDS . 'field.email', new StarterPlacement(true, 6)),
            new StarterField('newsletter', 'mail_consent', CoreFieldType::CONSENT, self::WORDS . 'field.mail_consent', new StarterPlacement(true), [
                'role' => FieldRole::MailConsent->value,
            ]),
        ];
    }
}
