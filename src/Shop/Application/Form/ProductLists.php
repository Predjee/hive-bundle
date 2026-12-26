<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Form;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Catalog\Application\Website\ProductCollectionsInterface;

/**
 * The lists of products a form can offer: one per collection of the catalogue.
 *
 * @internal
 */
final readonly class ProductLists
{
    /**
     * More is no choice anyone reads in a form.
     */
    public const int MAX_PRODUCTS = 200;

    public function __construct(
        private ProductCollectionsInterface $collections,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * @param string $words where the words around a name are
     *
     * @return array<string, string> name by key
     */
    public function names(string $locale, string $words = 'yiggle_hive.shop.option_list.'): array
    {
        $names = [];
        foreach ($this->collections->all($locale) as $collection) {
            $names[$collection->key] = $this->translator->trans($words . $collection->kind->value, [
                '%name%' => $collection->name,
            ], 'admin', $locale);
        }

        return $names;
    }

    /**
     * @return list<string> ids of the products shown in the language
     */
    public function productIds(string $list, string $locale): array
    {
        return $this->collections->productIds($list, $locale, self::MAX_PRODUCTS);
    }
}
