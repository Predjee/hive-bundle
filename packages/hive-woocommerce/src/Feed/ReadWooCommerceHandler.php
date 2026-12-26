<?php

declare(strict_types=1);

namespace Yiggle\HiveWooCommerce\Feed;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;

/**
 * @internal
 */
#[AsMessageHandler]
final readonly class ReadWooCommerceHandler
{
    public function __construct(
        private WooCommerceFeed $feed,
    ) {
    }

    public function __invoke(ReadWooCommerce $message): void
    {
        $this->feed->run();
    }
}
