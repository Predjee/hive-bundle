<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Controller\Website;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Yiggle\Hive\Catalog\Application\Category\CategoryPreviewInterface;

/**
 * The category page beside the admin's form, rendered by Sulu's preview with the name and order as they are typed.
 *
 * @internal
 */
#[AsController]
final readonly class CategoryPreviewController
{
    public const string CATEGORY = 'categoryId';

    public function __construct(
        private CategoryPreviewInterface $preview,
        private CatalogPreviewRenderer $renderer,
    ) {
    }

    public function __invoke(Request $request): Response
    {
        $form = $request->attributes->all()[ProductPreviewController::FORM] ?? [];
        $page = $this->preview->page((string) $request->attributes->get(self::CATEGORY), \is_array($form) ? $form : [], $request->getLocale());

        return $page === null
            ? throw new NotFoundHttpException()
            : $this->renderer->render($request, CategoryPageController::TEMPLATE, [
                'category' => $page,
            ]);
    }
}
