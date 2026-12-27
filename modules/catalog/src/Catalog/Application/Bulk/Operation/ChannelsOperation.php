<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Bulk\Operation;

use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;
use Yiggle\Hive\Catalog\Application\Bulk\BulkFields;
use Yiggle\Hive\Catalog\Application\Bulk\BulkInput;
use Yiggle\Hive\Catalog\Application\Bulk\OptionalBulkOperationInterface;
use Yiggle\Hive\Catalog\Application\Bulk\ProductEditorInterface;
use Yiggle\Hive\Catalog\Application\Channel\ProductChannels;

/**
 * Chooses on which websites the products are shown.
 *
 * @internal
 */
#[AsTaggedItem(priority: 25)]
final readonly class ChannelsOperation implements OptionalBulkOperationInterface
{
    private const string CHANNELS = 'channels_shown_on';

    public function __construct(
        private ProductChannels $channels,
    ) {
    }

    #[\Override]
    public static function key(): string
    {
        return 'channels';
    }

    #[\Override]
    public function label(): string
    {
        return 'yiggle_hive.catalog.channel.title';
    }

    #[\Override]
    public function isOffered(): bool
    {
        return $this->channels->choices() !== [];
    }

    #[\Override]
    public function fields(BulkFields $fields): void
    {
        $fields->fields()->select(self::CHANNELS, 'yiggle_hive.catalog.channel.shown_on')->choices($this->channels->choices());
    }

    #[\Override]
    public function apply(ProductEditorInterface $product, BulkInput $input): void
    {
        $this->channels->show($product->id(), $input->strings(self::CHANNELS));
    }
}
