<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\UserInterface\Twig;

use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;
use Yiggle\Hive\Shared\Application\Brand\SiteStylesheet;
use Yiggle\Hive\Shared\UserInterface\Controller\Website\SiteStylesheetController;

/**
 * `hive_site_brand()`: the house style for a page of the bundle that belongs to no form. `hive_catalog_brand()` is its older name.
 *
 * @internal
 */
final class SiteBrandExtension extends AbstractExtension
{
    public function __construct(
        private readonly SiteStylesheet $stylesheet,
        private readonly UrlGeneratorInterface $routes,
    ) {
    }

    #[\Override]
    public function getFunctions(): array
    {
        return [
            new TwigFunction('hive_site_brand', $this->brand(...)),
            new TwigFunction('hive_catalog_brand', $this->brand(...)),
        ];
    }

    /**
     * @return array{scope: string, url: ?string} the stylesheet's address, null when the house style changes nothing
     */
    public function brand(): array
    {
        $brand = $this->stylesheet->current();
        try {
            $url = $brand === null ? null : $this->routes->generate(SiteStylesheetController::ROUTE, [
                SiteStylesheetController::VERSION => $brand['version'],
            ]);
        } catch (RouteNotFoundException) {
            // A host without the bundle's website routes keeps the default look.
            $url = null;
        }

        return [
            'scope' => SiteStylesheet::SCOPE,
            'url' => $url,
        ];
    }
}
