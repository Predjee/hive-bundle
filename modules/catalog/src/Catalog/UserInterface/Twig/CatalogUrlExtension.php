<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Twig;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Website\CatalogUrlsInterface;

/**
 * `hive_product_url(id)` and `hive_category_url(id)`: the page of a product or category in the current language,
 * or null when it has none.
 *
 * @internal
 */
final class CatalogUrlExtension extends AbstractExtension
{
    public function __construct(
        private readonly CatalogUrlsInterface $urls,
        private readonly RequestStack $requestStack,
        #[Autowire(param: 'kernel.default_locale')]
        private readonly string $defaultLocale,
    ) {
    }

    #[\Override]
    public function getFunctions(): array
    {
        return [
            new TwigFunction('hive_product_url', fn (string $id): ?string => $this->url(CatalogAdminKeys::RESOURCE_KEY_PRODUCTS, $id)),
            new TwigFunction('hive_category_url', fn (string $id): ?string => $this->url(CatalogAdminKeys::RESOURCE_KEY_CATEGORIES, $id)),
        ];
    }

    private function url(string $resourceKey, string $id): ?string
    {
        return $this->urls->url($resourceKey, $id, $this->requestStack->getCurrentRequest()?->getLocale() ?? $this->defaultLocale);
    }
}
