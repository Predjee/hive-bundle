<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin;

/**
 * News as its screen sends it.
 *
 * @internal
 */
final readonly class NewsInput
{
    private function __construct(
        public string $subject,
        public string $text,
        public ?string $kind,
        public ?string $time,
        public bool $callsOff,
        public bool $givesBack,
    ) {
    }

    /**
     * @param array<mixed> $data
     */
    public static function of(array $data): self
    {
        return new self(
            OccasionInput::text($data, 'subject'),
            OccasionInput::text($data, 'text'),
            OccasionInput::text($data, 'kind') ?: null,
            OccasionInput::text($data, 'time') ?: null,
            ($data['callsOff'] ?? false) === true,
            ($data['givesBack'] ?? false) === true,
        );
    }
}
