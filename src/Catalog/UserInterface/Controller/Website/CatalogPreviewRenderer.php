<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Controller\Website;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Twig\Environment;

/**
 * A catalogue page the way Sulu's preview asks for it: the whole page once, with its `body` block between Sulu's
 * markers, then only that block while the editor types.
 *
 * @internal
 */
final readonly class CatalogPreviewRenderer
{
    private const string PREVIEW = '@YiggleHive/catalog/_preview.html.twig';

    public function __construct(
        private Environment $twig,
    ) {
    }

    /**
     * @param array<string, mixed> $parameters
     */
    public function render(Request $request, string $template, array $parameters): Response
    {
        if ($request->attributes->getBoolean('partial')) {
            return new Response($this->twig->load($template)->renderBlock('body', $parameters));
        }

        return new Response($this->twig->render(self::PREVIEW, $parameters + [
            'preview_page' => $template,
        ]));
    }
}
