<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Template;

use Yiggle\Hive\Form\Application\Kind\StarterField;
use Yiggle\Hive\Form\Application\Kind\StarterPlacement;
use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Form\Domain\FieldType\FieldRole;

/**
 * A customer tells what they need, to get an offer.
 *
 * @internal
 */
final readonly class QuoteTemplate implements FormTemplateInterface
{
    private const string LABEL = 'yiggle_hive.form.template.quote.';

    private const string WORDS = 'yiggle_hive.form.template.';

    #[\Override]
    public function key(): string
    {
        return 'form.quote';
    }

    #[\Override]
    public function position(): int
    {
        return 300;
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
        return 'pen';
    }

    #[\Override]
    public function steps(): array
    {
        return [
            'request' => self::WORDS . 'step.your_request',
            'details' => self::WORDS . 'step.your_details',
        ];
    }

    #[\Override]
    public function fields(): array
    {
        return [
            new StarterField('request', 'request', CoreFieldType::TEXTAREA, self::WORDS . 'field.request', new StarterPlacement(true)),
            new StarterField('request', 'wanted_by', CoreFieldType::DATE, self::WORDS . 'field.wanted_by', new StarterPlacement(width: 6)),
            new StarterField('request', 'attachment', CoreFieldType::FILE_UPLOAD, self::WORDS . 'field.attachment', new StarterPlacement()),
            new StarterField('details', 'company', CoreFieldType::TEXT, self::WORDS . 'field.company', new StarterPlacement(), [
                'role' => FieldRole::CompanyName->value,
            ]),
            new StarterField('details', 'first_name', CoreFieldType::TEXT, self::WORDS . 'field.first_name', new StarterPlacement(true, 6), [
                'role' => FieldRole::FirstName->value,
            ]),
            new StarterField('details', 'last_name', CoreFieldType::TEXT, self::WORDS . 'field.last_name', new StarterPlacement(true, 6), [
                'role' => FieldRole::LastName->value,
            ]),
            new StarterField('details', 'email', CoreFieldType::EMAIL, self::WORDS . 'field.email', new StarterPlacement(true, 6)),
            new StarterField('details', 'phone', CoreFieldType::TEL, self::WORDS . 'field.phone', new StarterPlacement(width: 6)),
        ];
    }
}
