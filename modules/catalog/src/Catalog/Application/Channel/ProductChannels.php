<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Channel;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Contracts\Service\ResetInterface;
use Yiggle\Hive\Catalog\Application\Website\OfferChangesInterface;
use Yiggle\Hive\Catalog\Domain\Event\ProductRemovedEvent;
use Yiggle\Hive\Catalog\Domain\Repository\HiddenChannelRepositoryInterface;

/**
 * On which channels a product is shown. With one channel this says nothing and asks nothing.
 *
 * @internal
 */
final class ProductChannels implements ResetInterface
{
    /**
     * @var array<string, array<string, int>> products that are hidden, by channel
     */
    private array $hidden = [];

    public function __construct(
        private readonly SalesChannelsInterface $channels,
        private readonly HiddenChannelRepositoryInterface $repository,
        private readonly OfferChangesInterface $changes,
    ) {
    }

    /**
     * @return array<string, string> name by key; none when there is nothing to choose
     */
    public function choices(): array
    {
        $all = $this->channels->all();

        return \count($all) > 1 ? $all : [];
    }

    /**
     * The channel to narrow products to; null when every product counts.
     */
    public function current(): ?string
    {
        $current = $this->channels->current();

        return $current !== null && isset($this->choices()[$current]) ? $current : null;
    }

    public function isShownHere(string $productId): bool
    {
        $channel = $this->current();
        if ($channel === null) {
            return true;
        }
        // Once for all the products of a page.
        $this->hidden[$channel] ??= array_flip($this->repository->productsHiddenOn($channel));

        return ! isset($this->hidden[$channel][$productId]);
    }

    /**
     * @return list<string>
     */
    public function shownOn(string $productId): array
    {
        $choices = array_map(strval(...), array_keys($this->choices()));

        return $choices === [] ? [] : array_values(array_diff($choices, $this->repository->ofProduct($productId)));
    }

    /**
     * @param list<string> $channels
     */
    public function show(string $productId, array $channels): void
    {
        $choices = array_map(strval(...), array_keys($this->choices()));
        if ($choices === []) {
            return;
        }
        $was = $this->shownOn($productId);
        $this->repository->hide($productId, array_values(array_diff($choices, $channels)));
        $this->reset();
        if (array_diff($was, $channels) !== [] || array_diff($channels, $was) !== []) {
            $this->changes->changed($productId);
        }
    }

    #[AsEventListener]
    public function onProductRemoved(ProductRemovedEvent $event): void
    {
        $this->repository->hide($event->productId, []);
        $this->reset();
    }

    #[\Override]
    public function reset(): void
    {
        $this->hidden = [];
    }
}
