<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Sync;

use Psr\Clock\ClockInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Catalog\Application\Job\ItemRefused;
use Yiggle\Hive\Catalog\Application\Website\WebsitePublicationInterface;
use Yiggle\Hive\Catalog\Domain\AttributeType\InvalidAttributeInput;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductOrigin;
use Yiggle\Hive\Catalog\Domain\Model\ProductSync;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\ProductSyncRepositoryInterface;

/**
 * @internal
 */
final readonly class ProductSynchroniser implements ProductSyncInterface
{
    private const string CREATED = 'created';

    private const string CHANGED = 'changed';

    private const string UNCHANGED = 'unchanged';

    public function __construct(
        private ProductRepositoryInterface $products,
        private ProductSyncRepositoryInterface $syncs,
        private IncomingProductWriter $writer,
        private WebsitePublicationInterface $website,
        private TranslatorInterface $translator,
        private ClockInterface $clock,
    ) {
    }

    #[\Override]
    public function sync(string $source, iterable $products): SyncReport
    {
        if ($source === '' || mb_strlen($source) > ProductOrigin::MAX_SOURCE) {
            throw new \InvalidArgumentException(\sprintf('A source has a name of at most %d characters.', ProductOrigin::MAX_SOURCE));
        }
        $done = array_fill_keys([self::CREATED, self::CHANGED, self::UNCHANGED], 0);
        $refused = [];
        foreach ($products as $incoming) {
            try {
                ++$done[$this->one($source, $incoming)];
                $this->products->saveAndForget();
            } catch (CatalogRuleViolation|InvalidAttributeInput|ItemRefused $refusal) {
                $this->products->forget();
                $refused[$incoming->item->externalId] = $this->reason($refusal);
                $this->see($source, $incoming->item->externalId);
            }
        }

        return new SyncReport($done[self::CREATED], $done[self::CHANGED], $done[self::UNCHANGED], $refused);
    }

    #[\Override]
    public function switchOffMissing(string $source, \DateTimeImmutable $since): int
    {
        return $this->each($this->syncs->unseenSince($source, $since), self::gone(...));
    }

    #[\Override]
    public function switchOff(string $source, array $externalIds): int
    {
        $products = array_filter(array_map($this->products->byExternalId(...), $externalIds), static fn (?Product $product): bool => $product?->getOrigin()->source === $source && ! $product->getOrigin()->gone);

        return $this->each(array_values(array_map(static fn (Product $product): string => $product->getId(), $products)), self::gone(...));
    }

    #[\Override]
    public function release(string $source): int
    {
        $products = $this->syncs->productsOf($source);
        $this->syncs->forget($source);

        return $this->each($products, static fn (Product $product) => $product->comeFrom(ProductOrigin::here()));
    }

    /**
     * @throws CatalogRuleViolation|InvalidAttributeInput|ItemRefused
     */
    private function one(string $source, IncomingProduct $incoming): string
    {
        $checksum = hash('sha256', serialize($incoming));
        $now = $this->clock->now();
        $product = $this->writer->find($source, $incoming);
        $sync = $product === null ? null : $this->syncs->of($product);
        if ($product !== null && $sync?->says($checksum) === true && ! $product->getOrigin()->gone) {
            $sync->see($now);

            return self::UNCHANGED;
        }
        $written = $this->writer->write($source, $incoming, $product);
        if ($sync === null) {
            $this->syncs->add(new ProductSync($written, $checksum, $now));
        } else {
            $sync->record($checksum, $now);
        }

        return $product === null ? self::CREATED : self::CHANGED;
    }

    /**
     * A product the source names but the catalogue refuses is not missing there.
     */
    private function see(string $source, string $externalId): void
    {
        $product = $this->products->byExternalId($externalId);
        if ($product !== null && $product->getOrigin()->source === $source) {
            $this->syncs->of($product)?->see($this->clock->now());
        }
        $this->products->saveAndForget();
    }

    /**
     * @param list<string>            $productIds
     * @param \Closure(Product): void $change
     */
    private function each(array $productIds, \Closure $change): int
    {
        foreach ($productIds as $id) {
            $product = $this->products->get($id);
            if ($product !== null) {
                $change($product);
                $this->website->productChanged($product);
            }
            $this->products->saveAndForget();
        }

        return \count($productIds);
    }

    private static function gone(Product $product): void
    {
        $product->comeFrom($product->getOrigin()->asGone());
        $product->enable(false);
    }

    private function reason(CatalogRuleViolation|InvalidAttributeInput|ItemRefused $refusal): string
    {
        return $this->translator->trans($refusal->getMessage(), $refusal->parameters, 'admin');
    }
}
