<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Controller\Website;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Yiggle\Hive\Catalog\Application\View\ProductPreviewInterface;
use Yiggle\Hive\Catalog\Application\Website\CatalogImagesInterface;

/**
 * The product page beside the admin's form, rendered by Sulu's preview with the form as it is typed; also a product
 * that is switched off or incomplete is shown, as the editor is working on it.
 *
 * @internal
 */
#[AsController]
final readonly class ProductPreviewController
{
    public const string PRODUCT = 'productId';

    public const string FORM = 'form';

    public function __construct(
        private ProductPreviewInterface $preview,
        private CatalogImagesInterface $images,
        private CatalogPreviewRenderer $renderer,
    ) {
    }

    public function __invoke(Request $request): Response
    {
        $form = $request->attributes->all()[self::FORM] ?? [];
        $product = $this->preview->view((string) $request->attributes->get(self::PRODUCT), \is_array($form) ? $form : [], $request->getLocale());
        if ($product === null) {
            throw new NotFoundHttpException();
        }

        return $this->renderer->render($request, ProductPageController::TEMPLATE, [
            'product' => $product,
            'variant' => null,
            'preview' => true,
            'images' => $this->images->resolve($product->imageIds(), $request->getLocale()),
        ]);
    }
}
