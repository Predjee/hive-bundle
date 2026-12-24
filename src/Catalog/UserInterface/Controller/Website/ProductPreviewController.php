<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Controller\Website;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Yiggle\Hive\Catalog\Application\View\ProductPreviewInterface;
use Yiggle\Hive\Catalog\Application\Website\CatalogImagesInterface;

/**
 * The product page beside the admin's form, rendered by Sulu's preview with the form as it is typed; also a product
 * that is switched off or incomplete is shown, as the editor is working on it.
 *
 * @internal
 */
final class ProductPreviewController extends AbstractController
{
    public const string PRODUCT = 'productId';

    public const string FORM = 'form';

    private const string PREVIEW = '@YiggleHive/catalog/_preview.html.twig';

    public function __construct(
        private readonly ProductPreviewInterface $preview,
        private readonly CatalogImagesInterface $images,
    ) {
    }

    public function __invoke(Request $request): Response
    {
        $form = $request->attributes->all()[self::FORM] ?? [];
        $product = $this->preview->view((string) $request->attributes->get(self::PRODUCT), \is_array($form) ? $form : [], $request->getLocale());
        if ($product === null) {
            throw new NotFoundHttpException();
        }

        $parameters = [
            'product' => $product,
            'variant' => null,
            'images' => $this->images->resolve($product->imageIds(), $request->getLocale()),
        ];
        // Sulu asks for the whole page once, then only for what changes while the editor types.
        if ($request->attributes->getBoolean('partial')) {
            return new Response($this->renderBlockView(ProductPageController::TEMPLATE, 'body', $parameters));
        }

        return $this->render(self::PREVIEW, $parameters + [
            'preview_page' => ProductPageController::TEMPLATE,
        ]);
    }
}
