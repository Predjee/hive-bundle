<?php

declare(strict_types=1);

namespace Yiggle\Hive\Processing\Application\Monitoring;

/**
 * @internal
 */
final readonly class Signal
{
    /**
     * @param list<string> $details lines that name what is wrong, shown as they are
     */
    public function __construct(
        public string $key,
        public SignalStatus $status,
        public ?int $count = null,
        public ?\DateTimeImmutable $at = null,
        public array $details = [],
    ) {
    }
}
