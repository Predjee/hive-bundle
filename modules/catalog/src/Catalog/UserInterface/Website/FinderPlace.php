<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Website;

use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Website\CatalogUrlsInterface;

/**
 * Where a finder stands, and so where its answer leads: back to the category or the search it narrows, else to everything
 * that fits. On the page of a product it says whether that one fits.
 *
 * @internal
 */
final readonly class FinderPlace
{
    public function __construct(
        private CatalogUrlsInterface $urls,
        private UrlGeneratorInterface $router,
    ) {
    }

    /**
     * What the finder keeps with every question.
     *
     * @param array<array-key, mixed> $query
     *
     * @return array<string, string>
     */
    public static function context(array $query): array
    {
        $context = [];
        foreach (['category', 'product', 'q'] as $name) {
            if (\is_string($query[$name] ?? null) && $query[$name] !== '') {
                $context[$name] = mb_substr($query[$name], 0, 200);
            }
        }

        return $context;
    }

    /**
     * @param array<string, string> $context
     */
    public function resultUrl(string $code, string $subject, array $context, string $locale): string
    {
        $fit = [
            'fit' => [
                $code => $subject,
            ],
        ];
        $category = isset($context['category']) ? $this->urls->url(CatalogAdminKeys::RESOURCE_KEY_CATEGORIES, $context['category'], $locale) : null;
        if ($category !== null) {
            return $category . '?' . http_build_query($fit);
        }

        return $this->router->generate('hive_catalog_search_in', [
            '_locale' => $locale,
        ] + array_intersect_key($context, [
            'q' => true,
        ]) + $fit);
    }
}
