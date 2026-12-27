<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\View;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * The products a product names, a list per property, such as its accessories.
 *
 * @internal
 */
final readonly class LinkedSections
{
    public function __construct(
        private LinkedProductsInterface $links,
        #[Autowire(param: 'yiggle_hive.catalog.linked_products')]
        private int $shown,
    ) {
    }

    /**
     * @param list<string> $without codes of properties shown in another way
     *
     * @return array<string, array<string, ProductView>> by the label of the property
     */
    public function of(ProductView $product, array $without): array
    {
        $sections = [];
        foreach (array_diff_key($product->links(), array_flip($without)) as $code => $links) {
            $products = $this->links->of($links, $product->locale, $this->shown);
            if ($products !== []) {
                $sections[$product->label($code)] = $products;
            }
        }

        return $sections;
    }
}
