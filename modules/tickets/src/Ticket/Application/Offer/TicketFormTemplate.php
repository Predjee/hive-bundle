<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Offer;

use Symfony\Component\DependencyInjection\Attribute\Exclude;
use Yiggle\Hive\Form\Application\Kind\StarterField;
use Yiggle\Hive\Form\Application\Kind\StarterPlacement;
use Yiggle\Hive\Form\Application\Template\FormTemplateInterface;
use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Form\Domain\FieldType\FieldRole;
use Yiggle\Hive\Ticket\Domain\Model\Kind;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Model\Part;

/**
 * When they come, who comes and how to reach them, as this event needs it.
 *
 * @internal
 */
#[Exclude]
final readonly class TicketFormTemplate implements FormTemplateInterface
{
    private const string WORDS = 'yiggle_hive.tickets.sell.';

    private const string FIELD = 'yiggle_hive.form.template.field.';

    private const string CHOICE = 'choice_with_price';

    /**
     * @param bool $byName each person with a name, instead of a number of each ticket
     */
    public function __construct(
        private Occasion $occasion,
        private bool $byName,
    ) {
    }

    #[\Override]
    public function key(): string
    {
        return 'tickets:' . $this->occasion->getId();
    }

    #[\Override]
    public function position(): int
    {
        return 0;
    }

    #[\Override]
    public function label(): string
    {
        return $this->occasion->getTitle();
    }

    #[\Override]
    public function description(): string
    {
        return '';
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
            ...($this->occasion->hasSharedTimes() ? [
                'when' => self::WORDS . 'when',
            ] : []),
            'who' => self::WORDS . ($this->byName ? 'who' : 'which'),
            'details' => self::WORDS . 'details',
        ];
    }

    #[\Override]
    public function fields(): array
    {
        return [
            ...($this->occasion->hasSharedTimes() ? [
                new StarterField('when', 'day', self::CHOICE, self::WORDS . 'day', new StarterPlacement(true), [
                    'presentation' => 'calendar',
                    'optionSource' => TimeOptions::KEY . ':' . $this->occasion->getId(),
                ]),
            ] : []),
            new StarterField('who', 'tickets', 'repeatable_group', self::WORDS . 'tickets', new StarterPlacement(true), $this->byName ? $this->people() : $this->counts()),
            ...array_map(static fn (Part $part): StarterField => new StarterField('who', 'time_' . $part->getPosition(), self::CHOICE, $part->getName(), new StarterPlacement(), [
                'presentation' => 'tiles',
                'optionSource' => TimeOptions::KEY . ':' . $part->getId(),
            ]), array_values(array_filter($this->occasion->getParts(), static fn (Part $part): bool => $part->hasOwnTimes()))),
            new StarterField('details', 'first_name', CoreFieldType::TEXT, self::FIELD . 'first_name', new StarterPlacement(true, 6), [
                'role' => FieldRole::FirstName->value,
            ]),
            new StarterField('details', 'last_name', CoreFieldType::TEXT, self::FIELD . 'last_name', new StarterPlacement(true, 6), [
                'role' => FieldRole::LastName->value,
            ]),
            new StarterField('details', 'email', CoreFieldType::EMAIL, self::FIELD . 'email', new StarterPlacement(true)),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function counts(): array
    {
        return [
            'presentation' => 'counts',
            'minRows' => 1,
            'rowFields' => [$this->ticket()],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function people(): array
    {
        return [
            'minRows' => 1,
            'takesList' => true,
            'rowLabel' => self::WORDS . 'person',
            'addLabel' => self::WORDS . 'add_person',
            'rowFields' => [...array_map(static fn (string $name): array => [
                'type' => CoreFieldType::TEXT,
                'name' => $name,
                'label' => self::FIELD . $name,
                'required' => true,
            ], ['first_name', 'last_name']), [
                ...$this->ticket(),
                'presentation' => 'cards',
            ]],
        ];
    }

    /**
     * What comes on top of a ticket is chosen with it.
     *
     * @return array<string, mixed>
     */
    private function ticket(): array
    {
        return [
            'type' => self::CHOICE,
            'name' => 'ticket',
            'label' => self::WORDS . 'ticket',
            'required' => true,
            'multiple' => array_any($this->occasion->getKinds(), static fn (Kind $kind): bool => $kind->isExtra()),
            'optionSource' => KindOptions::KEY . ':' . $this->occasion->getId(),
        ];
    }
}
