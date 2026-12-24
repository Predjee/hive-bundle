<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Controller\Website;

use Sulu\Bundle\PreviewBundle\Preview\PreviewContext;
use Sulu\Bundle\PreviewBundle\Preview\Provider\PreviewDefaultsProviderInterface;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;

/**
 * Tells Sulu's preview which product or category to render and with which unsaved form; Sulu keeps these in its preview
 * cache, so they are plain values. One instance per resource key.
 *
 * @internal
 */
final readonly class CatalogPreviewDefaults implements PreviewDefaultsProviderInterface
{
    /**
     * @param class-string $controller
     */
    public function __construct(
        private string $controller,
        private string $idAttribute,
        private string $securityContext,
    ) {
    }

    public static function products(): self
    {
        return new self(ProductPreviewController::class, ProductPreviewController::PRODUCT, CatalogAdminKeys::PRODUCTS_SECURITY_CONTEXT);
    }

    public static function categories(): self
    {
        return new self(CategoryPreviewController::class, CategoryPreviewController::CATEGORY, CatalogAdminKeys::CATEGORIES_SECURITY_CONTEXT);
    }

    #[\Override]
    public function getDefaults(PreviewContext $previewContext): array
    {
        return [
            '_controller' => $this->controller,
            $this->idAttribute => (string) $previewContext->getId(),
            ProductPreviewController::FORM => [],
        ];
    }

    #[\Override]
    public function updateValues(PreviewContext $previewContext, array $defaults, array $data): array
    {
        return [
            ProductPreviewController::FORM => $data,
        ] + $defaults;
    }

    #[\Override]
    public function updateContext(PreviewContext $previewContext, array $defaults, array $context): array
    {
        return $defaults;
    }

    #[\Override]
    public function getSecurityContext(PreviewContext $previewContext): string
    {
        return $this->securityContext;
    }
}
