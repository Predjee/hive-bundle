<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Twig;

use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Environment;
use Twig\Extension\AbstractExtension;
use Twig\Markup;
use Twig\TwigFunction;
use Yiggle\Hive\Catalog\UserInterface\Website\FinderPart;
use Yiggle\Hive\Catalog\UserInterface\Website\FinderPlace;

/**
 * `hive_finder(code)`: asks a visitor which car, printer or other thing they have, and leads to what fits it.
 *
 * @internal
 */
final class FinderExtension extends AbstractExtension
{
    public function __construct(
        private readonly FinderPart $part,
        private readonly FinderPlace $place,
        private readonly RequestStack $requestStack,
    ) {
    }

    #[\Override]
    public function getFunctions(): array
    {
        return [
            new TwigFunction('hive_finder', $this->finder(...), [
                'needs_environment' => true,
            ]),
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

    private function locale(): string
    {
        return $this->requestStack->getCurrentRequest()?->getLocale() ?? 'en';
    }
}
