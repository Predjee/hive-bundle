<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin;

/**
 * A door as an editor fills it in.
 *
 * @internal
 */
final readonly class GateInput
{
    /**
     * @param string|null $part  what is checked there, null when whoever scans chooses it
     * @param string      $until the last day, such as `2027-05-21`
     * @param string|null $opens the gate that opens for who is let in there
     */
    public function __construct(
        public string $name,
        public ?string $part,
        public string $until,
        public bool $sells,
        public bool $blocks,
        public ?string $opens = null,
    ) {
    }

    /**
     * @param array<mixed> $data
     */
    public static function of(array $data): self
    {
        return new self(
            OccasionInput::text($data, 'name'),
            OccasionInput::text($data, 'part') ?: null,
            OccasionInput::text($data, 'until'),
            ($data['sells'] ?? false) === true,
            ($data['blocks'] ?? false) === true,
            OccasionInput::text($data, 'opens') ?: null,
        );
    }
}
