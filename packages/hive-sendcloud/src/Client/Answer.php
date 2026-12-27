<?php

declare(strict_types=1);

namespace Yiggle\HiveSendcloud\Client;

use Yiggle\HiveSendcloud\Sendcloud;

/**
 * @internal
 */
final readonly class Answer
{
    /**
     * @param array<mixed> $data what Sendcloud put under `data`
     */
    public function __construct(
        public int $status,
        public array $data,
    ) {
    }
}
