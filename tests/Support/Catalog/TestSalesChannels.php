<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Catalog;

use Yiggle\Hive\Catalog\Application\Channel\SalesChannelsInterface;

/**
 * One website, until a test opens more.
 */
final class TestSalesChannels implements SalesChannelsInterface
{
    /**
     * @var array<string, string>
     */
    public array $channels = [];

    public ?string $current = null;

    #[\Override]
    public function all(): array
    {
        return $this->channels;
    }

    #[\Override]
    public function current(): ?string
    {
        return $this->current;
    }
}
