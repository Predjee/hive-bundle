<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Download;

use Yiggle\Hive\Catalog\Application\Product\ProductDirectoryInterface;
use Yiggle\Hive\Catalog\Application\Product\ProductFilesInterface;
use Yiggle\Hive\Catalog\Application\Set\SetPartsInterface;
use Yiggle\Hive\Ordering\Application\Refund\RefundedUnitsInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderState;
use Yiggle\Hive\Shop\Application\Stock\ShopAvailability;
use Yiggle\Hive\Submission\Domain\Model\ItemReference;

/**
 * What the customer of an order may download: as soon as it is paid, and until their money went back.
 *
 * @internal
 */
final readonly class Downloads
{
    public function __construct(
        private ProductDirectoryInterface $products,
        private ProductFilesInterface $productFiles,
        private DownloadFilesInterface $files,
        private SetPartsInterface $sets,
        private RefundedUnitsInterface $refunded,
    ) {
    }

    /**
     * @return list<OrderedDownload>
     */
    public function of(OrderInterface $order, string $locale): array
    {
        $names = self::isPaid($order) ? $this->withParts($this->items($order)) : [];
        $productOf = array_filter(array_map($this->products->productIdOf(...), array_combine(array_map(strval(...), array_keys($names)), array_map(strval(...), array_keys($names)))));
        $downloads = [];
        foreach ($this->productFiles->of($productOf, $locale) as $itemId => $mediaIds) {
            $files = array_values(array_filter(array_map(fn (int $id): ?DownloadFile => $this->files->find($id, $locale), $mediaIds)));
            if ($files !== []) {
                $downloads[] = new OrderedDownload($names[$itemId], $files);
            }
        }

        return $downloads;
    }

    public function file(OrderInterface $order, int $mediaId, string $locale): ?DownloadFile
    {
        foreach ($this->of($order, $locale) as $download) {
            foreach ($download->files as $file) {
                if ($file->id === $mediaId) {
                    return $file;
                }
            }
        }

        return null;
    }

    /**
     * The files of what is in a set too, under the name of the set.
     *
     * @param array<string, string> $names
     *
     * @return array<string, string>
     */
    private function withParts(array $names): array
    {
        foreach ($this->sets->of(array_map(strval(...), array_keys($names))) as $setId => $parts) {
            $names += array_fill_keys(array_keys($parts), $names[$setId]);
        }

        return $names;
    }

    private static function isPaid(OrderInterface $order): bool
    {
        return \in_array($order->getState(), [OrderState::Paid, OrderState::PartiallyRefunded], true)
            || ($order->getState() === OrderState::Placed && $order->getTotal()->minor === 0);
    }

    /**
     * Without what the money went back for.
     *
     * @return array<string, string> name by item id
     */
    private function items(OrderInterface $order): array
    {
        $names = [];
        $refunded = $this->refunded->of($order);
        foreach ($order->getLines() as $line) {
            $itemId = $line->getItemReference() === null ? null : ShopAvailability::itemId(new ItemReference($line->getItemReference()));
            if ($itemId !== null && ($refunded[(int) $line->getId()] ?? 0) < $line->getQuantity()) {
                $names[$itemId] = $line->getLabel();
            }
        }

        return $names;
    }
}
