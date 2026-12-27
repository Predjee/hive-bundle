<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Channel;

/**
 * Where products are shown, such as the websites of one installation. With Sulu these are its webspaces; alias it to a class of your own to add a
 * channel, or to decide in another way which one a visitor is on.
 *
 * @api
 */
interface SalesChannelsInterface
{
    /**
     * Keys of at most 64 letters, digits, `_` and `-`. With fewer than two there is nothing to choose.
     *
     * @return array<string, string> name by key
     */
    public function all(): array;

    /**
     * The one of this request; null outside a website, where every product counts.
     */
    public function current(): ?string;
}
