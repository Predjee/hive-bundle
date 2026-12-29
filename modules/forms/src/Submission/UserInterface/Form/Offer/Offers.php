<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Form\Offer;

use Symfony\Component\String\Slugger\AsciiSlugger;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Domain\Model\FieldConfig;
use Yiggle\Hive\Shared\Application\Time\SiteClock;

/**
 * Options as the theme shows them on a card, in a calendar or on a tile.
 *
 * @internal
 *
 * @phpstan-import-type Option from FieldConfig
 * @phpstan-type Offer array{value: string, name: string, label: string, description: string|null, day: string|null, date: array{number: string, weekday: string, month: string}|null, image: string|null, price: string|null, priceMinor: int|null, priceEntered: mixed, from: string|null, fromMinor: int|null, left: int|null, soldOut: bool, onTop: bool}
 */
final readonly class Offers
{
    /**
     * More than this says nothing to who chooses.
     */
    private const int FEW = 20;

    public function __construct(
        private SiteClock $clock,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * @param list<string> $full values without a place left
     *
     * @return array<string, Offer> by value
     */
    public function of(FieldConfig $question, array $full = []): array
    {
        $slugs = new AsciiSlugger();
        $offers = [];
        foreach (array_filter($question->options(), static fn (array $option): bool => $option['offered']) as $option) {
            $offers[$option['value']] = [
                ...$this->offer($option),
                'name' => $slugs->slug($option['label'])->lower()->toString(),
                'soldOut' => $option['soldOut'] || \in_array($option['value'], $full, true),
            ];
        }

        return $offers;
    }

    /**
     * @param Option $option
     *
     * @return array{value: string, label: string, description: string|null, day: string|null, date: array{number: string, weekday: string, month: string}|null, image: string|null, price: string|null, priceMinor: int|null, priceEntered: mixed, from: null, fromMinor: int|null, left: int|null, onTop: bool}
     */
    private function offer(array $option): array
    {
        return [
            'value' => $option['value'],
            'label' => $option['shortLabel'] ?? $option['label'],
            'description' => $option['description'],
            'day' => $option['day'],
            'date' => $option['day'] === null ? null : $this->date($option['day']),
            'image' => $option['image'],
            // Without its own words a part that knows prices fills it in.
            'price' => $option['hint'],
            'priceMinor' => $option['priceMinor'],
            'priceEntered' => $option['price'],
            'from' => null,
            'fromMinor' => $option['fromMinor'],
            'left' => $option['left'] !== null && $option['left'] <= self::FEW ? $option['left'] : null,
            'onTop' => $option['onTop'],
        ];
    }

    /**
     * Every month from the first day to the last one, a week per row.
     *
     * @param array<string, Offer> $offers
     *
     * @return list<array{title: string, weeks: list<list<array{number: int, values: list<string>}|null>>}> empty when one is for no day
     */
    public function months(array $offers): array
    {
        $days = [];
        foreach ($offers as $value => $offer) {
            if ($offer['day'] === null) {
                return [];
            }
            $days[$offer['day']][] = (string) $value;
        }
        if ($days === []) {
            return [];
        }
        $months = [];
        $last = substr((string) max(array_keys($days)), 0, 7);
        for ($month = substr((string) min(array_keys($days)), 0, 7); $month <= $last; $month = $this->day($month . '-01')->modify('+1 month')->format('Y-m')) {
            $months[] = [
                'title' => $this->clock->text($this->day($month . '-01'), 'yyyyMMMM', $this->translator->getLocale()),
                'weeks' => $this->weeks($month, $days),
            ];
        }

        return $months;
    }

    /**
     * @return list<string> from Monday
     */
    public function weekdays(): array
    {
        // The first of January 2024 was a Monday.
        return array_map(fn (int $day): string => $this->clock->text($this->day('2024-01-0' . $day), 'EEE', $this->translator->getLocale()), range(1, 7));
    }

    /**
     * @param array<string, list<string>> $days
     *
     * @return list<list<array{number: int, values: list<string>}|null>>
     */
    private function weeks(string $month, array $days): array
    {
        $first = $this->day($month . '-01');
        $cells = array_fill(0, (int) $first->format('N') - 1, null);
        foreach (range(1, (int) $first->format('t')) as $number) {
            $cells[] = [
                'number' => $number,
                'values' => $days[\sprintf('%s-%02d', $month, $number)] ?? [],
            ];
        }

        return array_chunk(array_pad($cells, (int) ceil(\count($cells) / 7) * 7, null), 7);
    }

    /**
     * @return array{number: string, weekday: string, month: string}
     */
    private function date(string $day): array
    {
        $noon = $this->day($day);
        $locale = $this->translator->getLocale();

        return [
            'number' => $noon->format('j'),
            'weekday' => $this->clock->text($noon, 'EEE', $locale),
            'month' => $this->clock->text($noon, 'MMM', $locale),
        ];
    }

    private function day(string $day): \DateTimeImmutable
    {
        return $this->clock->read($day . 'T12:00') ?? throw new \InvalidArgumentException('A day is written as 2027-07-24.');
    }
}
