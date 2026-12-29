<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Offer;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Application\OptionSource\AsOptionSource;
use Yiggle\Hive\Form\Application\OptionSource\OptionListsInterface;
use Yiggle\Hive\Form\Application\OptionSource\OptionRequest;
use Yiggle\Hive\Form\Application\OptionSource\SourceOption;
use Yiggle\Hive\Ticket\Application\Places\PlacesLeft;
use Yiggle\Hive\Ticket\Application\Places\TicketPlaces;
use Yiggle\Hive\Ticket\Domain\Model\Kind;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Repository\OccasionRepositoryInterface;

/**
 * The kinds of tickets of an occasion as choices in any form, with their price and the places that are left.
 *
 * @internal
 */
#[AsOptionSource(self::KEY)]
final readonly class KindOptions implements OptionListsInterface
{
    public const string KEY = 'tickets';

    public function __construct(
        private OccasionRepositoryInterface $occasions,
        private PlacesLeft $places,
        private TranslatorInterface $translator,
    ) {
    }

    #[\Override]
    public function lists(string $locale): array
    {
        $lists = [];
        foreach ($this->occasions->all() as $occasion) {
            $lists[$occasion->getId()] = $this->translator->trans('yiggle_hive.tickets.list.kinds', [
                '%event%' => $occasion->getTitle(),
            ], 'admin', $locale);
        }

        return $lists;
    }

    #[\Override]
    public function options(string $list, OptionRequest $request): array
    {
        $occasion = $this->occasions->find($list);
        $left = $occasion === null ? [] : $this->places->ofKinds($occasion);

        return array_map(static function (Kind $kind) use ($left): SourceOption {
            $option = new SourceOption($kind->getId(), mb_strcut($kind->getName(), 0, SourceOption::MAX_LENGTH), $kind->getPriceMinor(), itemReference: TicketPlaces::reference($kind->getId())->value);
            if (! $kind->isOnSale()) {
                return $option->notOffered();
            }

            return $left[$kind->getId()] === 0 ? $option->soldOut() : $option;
        }, $occasion?->getKinds() ?? []);
    }

    #[\Override]
    public function pricesIncludeTax(): ?bool
    {
        return null;
    }
}
