<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Content;

use Sulu\Content\Application\ResourceLoader\Loader\ResourceLoaderInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Catalog\Application\View\ProductViewProviderInterface;

/**
 * Turns the product ids of a selection or smart content into the products a page may show, as `ProductView`s.
 *
 * @internal
 */
#[AutoconfigureTag('sulu_content.resource_loader', [
    'type' => self::KEY,
])]
final readonly class ProductResourceLoader implements ResourceLoaderInterface
{
    public const string KEY = 'hive_catalog_product';

    public function __construct(
        private ProductViewProviderInterface $views,
        #[Autowire(param: 'kernel.default_locale')]
        private string $defaultLocale,
    ) {
    }

    #[\Override]
    public function load(array $ids, ?string $locale, array $params = []): array
    {
        $loaded = [];
        foreach ($ids as $id) {
            $view = $this->views->product((string) $id, $locale ?? $this->defaultLocale);
            if ($view instanceof ProductView && $view->isShown()) {
                $loaded[$id] = $view;
            }
        }

        return $loaded;
    }

    #[\Override]
    public static function getKey(): string
    {
        return self::KEY;
    }
}
