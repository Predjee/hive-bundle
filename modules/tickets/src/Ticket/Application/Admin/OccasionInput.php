<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin;

use Yiggle\Hive\Shared\Domain\WholeNumber;

/**
 * What the screen of an event sends. Parts and kinds that are new have an id the browser made up, so the one can name the other.
 *
 * @internal
 */
final readonly class OccasionInput
{
    /**
     * @param list<PartInput> $parts
     * @param list<KindInput> $kinds
     */
    private function __construct(
        public string $title,
        public string $place,
        public ?int $daysAhead,
        public ?int $changeHours,
        public array $parts,
        public array $kinds,
    ) {
    }

    /**
     * @param array<mixed> $data
     */
    public static function of(array $data): self
    {
        return new self(
            self::text($data, 'title'),
            self::text($data, 'place'),
            WholeNumber::of($data['daysAhead'] ?? null),
            WholeNumber::of($data['changeHours'] ?? null),
            array_map(PartInput::of(...), self::records($data, 'parts')),
            array_map(KindInput::of(...), self::records($data, 'kinds')),
        );
    }

    /**
     * @param array<mixed> $data
     */
    public static function text(array $data, string $key): string
    {
        return \is_scalar($data[$key] ?? null) ? trim((string) $data[$key]) : '';
    }

    /**
     * @param array<mixed> $data
     *
     * @return list<array<mixed>>
     */
    public static function records(array $data, string $key): array
    {
        return array_values(array_filter(\is_array($data[$key] ?? null) ? $data[$key] : [], \is_array(...)));
    }
}
