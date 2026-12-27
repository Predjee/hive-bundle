<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Website;

use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;
use Twig\Environment;
use Yiggle\Hive\Catalog\Application\Set\SetContent;
use Yiggle\Hive\Catalog\Application\Set\SetContentsInterface;
use Yiggle\Hive\Catalog\Application\View\ProductSectionInterface;
use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Shared\Domain\Money\Money;
use Yiggle\Hive\Shop\Application\Cart\SellableItems;

/**
 * What the parts of a set cost on their own, when that is more.
 *
 * @internal
 */
#[AsTaggedItem(priority: 49)]
final readonly class BoughtSeparately implements ProductSectionInterface
{
    public function __construct(
        private SetContentsInterface $sets,
        private SellableItems $items,
        private Environment $twig,
    ) {
    }

    #[\Override]
    public function section(ProductView $product): string
    {
        $contents = $product->identity->axes === [] ? $this->sets->contents([$product->id()], $product->locale)[$product->id()] ?? [] : [];
        $separately = $contents === [] ? null : $this->separately($contents, $product->locale);
        $own = $separately === null ? null : $this->items->one($product->id(), $product->id(), $product->locale)?->price;

        return $own === null || $separately->minor <= $own->minor ? '' : $this->twig->render('@YiggleHive/shop/_bought_separately.html.twig', [
            'separately' => $separately,
            'saved' => new Money($separately->minor - $own->minor, $own->currency),
            'locale' => $product->locale,
        ]);
    }

    #[\Override]
    public function facts(ProductView $product): array
    {
        return [];
    }

    /**
     * Null when one of them is not sold on its own.
     *
     * @param non-empty-list<SetContent> $contents
     */
    private function separately(array $contents, string $locale): ?Money
    {
        $items = $this->items->all(array_combine(array_map(static fn (SetContent $part): string => $part->shown->itemId(), $contents), array_map(static fn (SetContent $part): string => $part->product->id(), $contents)), $locale);
        $total = 0;
        foreach ($contents as $part) {
            $item = $items[$part->shown->itemId()] ?? null;
            if ($item === null) {
                return null;
            }
            $total += $part->units * $item->usual()->minor;
        }

        return new Money($total, $item->price->currency);
    }
}
