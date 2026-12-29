<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Infrastructure\Sulu\Settings;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Ticket\Domain\Model\Kind;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Repository\OccasionRepositoryInterface;

/**
 * What a form can give: a new event, a kind of ticket of one there is, or what somebody chooses in the form itself.
 *
 * @internal
 */
final readonly class TicketKindValuesProvider
{
    public const string NEW_EVENT = 'new';

    private const string CHOSEN = 'chosen:';

    public function __construct(
        private OccasionRepositoryInterface $occasions,
        private TranslatorInterface $translator,
    ) {
    }

    public static function valueOf(Occasion $occasion, ?Kind $kind): string
    {
        return $kind?->getId() ?? self::CHOSEN . $occasion->getId();
    }

    public static function occasionIn(string $value): string
    {
        return str_starts_with($value, self::CHOSEN) ? substr($value, \strlen(self::CHOSEN)) : '';
    }

    /**
     * @return list<array{name: string, title: string}>
     */
    public function getValues(): array
    {
        $values = [[
            'name' => self::NEW_EVENT,
            'title' => $this->translator->trans('yiggle_hive.tickets.form.kind_new', [], 'admin'),
        ]];
        foreach ($this->occasions->all() as $occasion) {
            foreach (array_filter($occasion->getKinds(), static fn (Kind $kind): bool => ! $kind->isExtra()) as $kind) {
                $values[] = [
                    'name' => $kind->getId(),
                    'title' => $occasion->getTitle() . ' – ' . $kind->getName(),
                ];
            }
            $values[] = [
                'name' => self::valueOf($occasion, null),
                'title' => $this->translator->trans('yiggle_hive.tickets.form.kind_chosen', [
                    '%event%' => $occasion->getTitle(),
                ], 'admin'),
            ];
        }

        return $values;
    }
}
