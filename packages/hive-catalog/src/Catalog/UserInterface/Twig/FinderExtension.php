<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Twig;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Environment;
use Twig\Extension\AbstractExtension;
use Twig\Markup;
use Twig\TwigFunction;
use Yiggle\Hive\Catalog\Application\Fit\ProductFits;
use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Catalog\UserInterface\Website\FinderPart;
use Yiggle\Hive\Catalog\UserInterface\Website\FinderPlace;

/**
 * `hive_finder(code)`: asks a visitor which car, printer or other thing they have, and leads to what fits it.
 *
 * @internal
 */
final class FinderExtension extends AbstractExtension
{
    /**
     * @var \WeakMap<Request, list<string>>
     */
    private readonly \WeakMap $codes;

    public function __construct(
        private readonly FinderPart $part,
        private readonly FinderPlace $place,
        private readonly ProductFits $fits,
        private readonly UrlGeneratorInterface $router,
        private readonly RequestStack $requestStack,
    ) {
        $this->codes = new \WeakMap();
    }

    #[\Override]
    public function getFunctions(): array
    {
        return [
            new TwigFunction('hive_finder', $this->finder(...), [
                'needs_environment' => true,
            ]),
            new TwigFunction('hive_fit_checks', $this->checks(...)),
            new TwigFunction('hive_fit_url', fn (string $code, string $subjectId): string => $this->place->resultUrl($code, $subjectId, [], $this->locale())),
        ];
    }

    /**
     * @param string                $code    of the property that says what products fit
     * @param array<string, string> $context `category`, `product` or `q`: where it stands
     *
     * @return Markup|string empty when no property with this code says what products fit
     */
    public function finder(Environment $twig, string $code, array $context = []): Markup|string
    {
        $part = $this->part->of($code, FinderPlace::context($context), $this->locale());

        return $part === null ? '' : new Markup($twig->render(FinderPart::TEMPLATE, $part), 'UTF-8');
    }

    /**
     * Where to ask whether a product fits what the visitor has; the answer has `data-fits` with yes or no.
     *
     * @return array<string, string> address by the code of the property, none for a product that fits everything
     */
    public function checks(ProductView $product): array
    {
        $addresses = [];
        foreach ($this->codes() as $code) {
            if (! isset($product->values()[$code]) || $product->linkedIn($code) === []) {
                continue;
            }
            $addresses[$code] = $this->router->generate('hive_catalog_finder', [
                '_locale' => $this->locale(),
                'code' => $code,
                'product' => $product->identity->productId,
            ]);
        }

        return $addresses;
    }

    /**
     * Read once per page, however many lines the cart has.
     *
     * @return list<string>
     */
    private function codes(): array
    {
        $request = $this->requestStack->getCurrentRequest();

        return $request === null ? $this->fits->codes() : $this->codes[$request] ??= $this->fits->codes();
    }

    private function locale(): string
    {
        return $this->requestStack->getCurrentRequest()?->getLocale() ?? 'en';
    }
}
