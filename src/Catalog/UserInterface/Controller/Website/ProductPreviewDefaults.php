<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Controller\Website;

use Sulu\Bundle\PreviewBundle\Preview\PreviewContext;
use Sulu\Bundle\PreviewBundle\Preview\Provider\PreviewDefaultsProviderInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;

/**
 * Tells Sulu's preview which product to render and with which unsaved form; Sulu keeps these in its preview cache, so
 * they are plain values.
 *
 * @internal
 */
#[AutoconfigureTag('sulu_preview.object_provider', [
    'provider-key' => CatalogAdminKeys::RESOURCE_KEY_PRODUCTS,
])]
final readonly class ProductPreviewDefaults implements PreviewDefaultsProviderInterface
{
    #[\Override]
    public function getDefaults(PreviewContext $previewContext): array
    {
        return [
            '_controller' => ProductPreviewController::class,
            ProductPreviewController::PRODUCT => (string) $previewContext->getId(),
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
        return CatalogAdminKeys::PRODUCTS_SECURITY_CONTEXT;
    }
}
