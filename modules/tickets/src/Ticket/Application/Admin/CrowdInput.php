<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin;

use Yiggle\Hive\Shared\Domain\WholeNumber;

/**
 * How many people can be inside at once, as the planning screen sends it.
 *
 * @internal
 */
final readonly class CrowdInput
{
    private function __construct(
        public ?int $most,
        public ?int $stay,
    ) {
    }

    /**
     * @param array<mixed> $data
     *
     * @return self|null when nothing was said about it, so it stays as it is
     */
    public static function of(array $data): ?self
    {
        $crowd = $data['crowd'] ?? null;

        return \is_array($crowd) ? new self(WholeNumber::of($crowd['most'] ?? null), WholeNumber::of($crowd['stay'] ?? null)) : null;
    }
}
