<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Model;

use Doctrine\ORM\Mapping as ORM;

/**
 * A product is not shown on one channel. Without a row it is, so a new channel starts with every product.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_catalog_hidden_channels')]
#[ORM\Index(name: 'hive_catalog_hidden_channels_channel', columns: ['channel'])]
final class HiddenOnChannel
{
    public function __construct(
        #[ORM\Id]
        #[ORM\Column(name: 'product_id', length: 36)]
        private string $productId,
        #[ORM\Id]
        #[ORM\Column(name: 'channel', length: 64)]
        private string $channel,
    ) {
    }

    public function getProductId(): string
    {
        return $this->productId;
    }

    public function getChannel(): string
    {
        return $this->channel;
    }
}
