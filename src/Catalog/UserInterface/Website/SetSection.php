<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Website;

use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;
use Twig\Environment;
use Yiggle\Hive\Catalog\Application\Set\SetContentsInterface;
use Yiggle\Hive\Catalog\Application\View\LeadingSectionInterface;
use Yiggle\Hive\Catalog\Application\View\ProductView;

/**
 * *In this set* on a product's page, of the product or of each of its variants.
 *
 * @internal
 */
#[AsTaggedItem(priority: 50)]
final readonly class SetSection implements LeadingSectionInterface
{
    public function __construct(
        private SetContentsInterface $sets,
        private Environment $twig,
    ) {
    }

    #[\Override]
    public function section(ProductView $product): string
    {
        $items = $product->items();
        $contents = $this->sets->contents(array_map(static fn (ProductView $item): string => $item->itemId(), $items), $product->locale);
        $sets = [];
        foreach ($items as $item) {
            if (($contents[$item->itemId()] ?? []) !== []) {
                $sets[] = [
                    'name' => $item->isVariant() ? $item->variantLabel() : '',
                    'contents' => $contents[$item->itemId()],
                ];
            }
        }

        return $sets === [] ? '' : $this->twig->render('@YiggleHive/catalog/_set.html.twig', [
            'sets' => $sets,
        ]);
    }

    #[\Override]
    public function facts(ProductView $product): array
    {
        return [];
    }
}
