<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin;

/**
 * The usual week or a period, as the planning screen sends it.
 *
 * @internal
 */
final readonly class RuleInput
{
    /**
     * @param list<HoursInput> $hours
     */
    private function __construct(
        public string $id,
        public string $name,
        public bool $usual,
        public ?string $from,
        public ?string $until,
        public array $hours,
    ) {
    }

    /**
     * @param array<mixed> $data
     */
    public static function of(array $data): self
    {
        return new self(
            OccasionInput::text($data, 'id'),
            OccasionInput::text($data, 'name'),
            ($data['usual'] ?? false) === true,
            OccasionInput::text($data, 'from') ?: null,
            OccasionInput::text($data, 'until') ?: null,
            array_map(HoursInput::of(...), OccasionInput::records($data, 'hours')),
        );
    }

    /**
     * @param array<mixed> $data
     *
     * @return list<self>
     */
    public static function all(array $data): array
    {
        return array_map(self::of(...), OccasionInput::records($data, 'rules'));
    }

    /**
     * Only the usual week goes on without an end.
     */
    public function hasDays(): bool
    {
        return array_all([$this->from, $this->until], fn (?string $day): bool => $day === null ? $this->usual : self::isDay($day));
    }

    private static function isDay(string $day): bool
    {
        $read = \DateTimeImmutable::createFromFormat('!Y-m-d', $day);

        return $read !== false && $read->format('Y-m-d') === $day;
    }
}
