<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Shared\Domain\Money\Currency;
use Yiggle\Hive\Ticket\Application\Places\InUse;
use Yiggle\Hive\Ticket\Domain\Model\Kind;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Model\Part;
use Yiggle\Hive\Ticket\Domain\OccasionNotChanged;

/**
 * Makes an event what the screen says. What somebody has a ticket for stays, so their ticket keeps its meaning.
 *
 * @internal
 */
final readonly class OccasionEditor
{
    private Currency $currency;

    public function __construct(
        private InUse $inUse,
        private SiteClock $clock,
        #[Autowire(param: 'yiggle_hive.currency')]
        string $currency,
    ) {
        $this->currency = Currency::of($currency);
    }

    /**
     * @return array<string, Kind> by the id the screen gave it
     */
    public function change(Occasion $occasion, OccasionInput $input): array
    {
        self::check($input);
        $occasion->rename(mb_substr($input->title, 0, Occasion::MAX_LENGTH));
        $occasion->happenAt($input->place);
        $occasion->offerTimes($input->daysAhead, $input->changeHours);
        $inUse = $this->inUse->of($occasion);
        $this->removeOthers($occasion, $input, $inUse);
        $parts = [];
        foreach ($input->parts as $position => $one) {
            $parts[$one->id] = $this->part($occasion, $one, $position);
        }
        $kinds = [];
        foreach ($input->kinds as $position => $one) {
            $kinds[$one->id] = $this->kind($occasion, $one, $position, $parts);
        }

        return $kinds;
    }

    private static function check(OccasionInput $input): void
    {
        $reason = match (true) {
            $input->title === '' => 'title',
            $input->parts === [] => 'no_part',
            $input->kinds === [] => 'no_kind',
            array_any([...$input->parts, ...$input->kinds], static fn (PartInput|KindInput $one): bool => $one->name === '') => 'name',
            default => null,
        };
        if ($reason !== null) {
            throw OccasionNotChanged::because($reason);
        }
        $closed = array_find($input->kinds, static fn (KindInput $kind): bool => $kind->access === [] && ! $kind->extra);
        if ($closed !== null) {
            throw OccasionNotChanged::because('opens_nothing', $closed->name);
        }
    }

    /**
     * @param array<string, true> $inUse
     */
    private function removeOthers(Occasion $occasion, OccasionInput $input, array $inUse): void
    {
        foreach (array_filter($occasion->getKinds(), static fn (Kind $kind): bool => ! \in_array($kind->getId(), array_column($input->kinds, 'id'), true)) as $kind) {
            isset($inUse[$kind->getId()]) ? throw OccasionNotChanged::because('kind_in_use', $kind->getName()) : $occasion->removeKind($kind);
        }
        foreach (array_filter($occasion->getParts(), static fn (Part $part): bool => ! \in_array($part->getId(), array_column($input->parts, 'id'), true)) as $part) {
            isset($inUse[$part->getId()]) ? throw OccasionNotChanged::because('part_in_use', $part->getName()) : $occasion->removePart($part);
        }
    }

    private function part(Occasion $occasion, PartInput $input, int $position): Part
    {
        $name = mb_substr($input->name, 0, Occasion::MAX_LENGTH);
        $part = $occasion->part($input->id) ?? $occasion->addPart($name);
        $part->rename($name, $position);
        $part->expectAtChosenTime($input->atChosenTime, $input->minutesEarly, $input->ownTimes);
        $part->completeAfter($input->goal);
        $part->watchWhoLeaves($input->leaving);
        $this->during($name, static fn (?\DateTimeImmutable $from, ?\DateTimeImmutable $until) => $part->open($from, $until), $input->from, $input->until);

        return $part;
    }

    /**
     * @param \Closure(\DateTimeImmutable|null, \DateTimeImmutable|null): void $set
     */
    private function during(string $name, \Closure $set, ?string $from, ?string $until): void
    {
        try {
            $set($this->clock->read($from), $this->clock->read($until));
        } catch (\InvalidArgumentException) {
            throw OccasionNotChanged::because('until_before_from', $name);
        }
    }

    /**
     * @param array<string, Part> $parts
     */
    private function kind(Occasion $occasion, KindInput $input, int $position, array $parts): Kind
    {
        $name = mb_substr($input->name, 0, Occasion::MAX_LENGTH);
        $kind = $occasion->kind($input->id) ?? $occasion->addKind($name);
        $kind->rename($name, $position);
        $kind->describe($input->description);
        $kind->sell($this->currency->toMinor($input->price ?? 0), $input->places, $input->onSale);
        $kind->lastFor($input->daysValid);
        $kind->comeOnTop($input->extra, $input->needsTicket);
        $this->during($name, static fn (?\DateTimeImmutable $from, ?\DateTimeImmutable $until) => $kind->sellBetween($from, $until), $input->saleFrom, $input->saleUntil);
        foreach ($parts as $id => $part) {
            $access = $input->access[$id] ?? null;
            $access === null ? $kind->giveNoAccessTo($part) : $kind->giveAccess($part, $access['times'], $access['per']);
        }

        return $kind;
    }
}
