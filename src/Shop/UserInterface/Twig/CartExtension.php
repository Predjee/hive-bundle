<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Twig;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Environment;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;
use Yiggle\Hive\Shop\UserInterface\Controller\Website\ChangeCartController;
use Yiggle\Hive\Shop\UserInterface\Website\CartCookie;
use Yiggle\Hive\Shop\UserInterface\Website\CartUrls;

/**
 * `hive_cart_link()` for the site's header, and the addresses the cart's own templates use.
 *
 * @internal
 */
final class CartExtension extends AbstractExtension
{
    private const string TEMPLATE = '@YiggleHive/shop/_cart_link.html.twig';

    public function __construct(
        private readonly CartUrls $urls,
        private readonly RequestStack $requestStack,
        #[Autowire(param: 'kernel.default_locale')]
        private readonly string $defaultLocale,
    ) {
    }

    #[\Override]
    public function getFunctions(): array
    {
        return [
            new TwigFunction('hive_cart_link', $this->link(...), [
                'needs_environment' => true,
                'is_safe' => ['html'],
            ]),
            new TwigFunction('hive_cart_url', fn (): ?string => $this->urls->to($this->locale())),
            new TwigFunction('hive_cart_change_url', fn (): ?string => $this->urls->to($this->locale(), ChangeCartController::ROUTE)),
        ];
    }

    public function link(Environment $twig): string
    {
        $url = $this->urls->to($this->locale());

        return $url === null ? '' : $twig->render(self::TEMPLATE, [
            'url' => $url,
            'cookie' => CartCookie::UNITS,
        ]);
    }

    private function locale(): string
    {
        return $this->requestStack->getCurrentRequest()?->getLocale() ?? $this->defaultLocale;
    }
}
