<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\UserInterface\Twig;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Environment;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;
use Yiggle\Hive\Account\UserInterface\Controller\Website\AccountPageController;

/**
 * `hive_account_link()` for the site's header. It says the same to everybody, so the page around it can be cached.
 *
 * @internal
 */
final class AccountExtension extends AbstractExtension
{
    public function __construct(
        private readonly UrlGeneratorInterface $routes,
        private readonly RequestStack $requests,
        #[Autowire(param: 'kernel.default_locale')]
        private readonly string $defaultLocale,
    ) {
    }

    #[\Override]
    public function getFunctions(): array
    {
        return [
            new TwigFunction('hive_account_link', $this->link(...), [
                'needs_environment' => true,
                'is_safe' => ['html'],
            ]),
        ];
    }

    /**
     * Nothing at a host that does not load the bundle's website routes.
     */
    public function link(Environment $twig): string
    {
        try {
            $url = $this->routes->generate(AccountPageController::ROUTE, [
                '_locale' => $this->requests->getCurrentRequest()?->getLocale() ?? $this->defaultLocale,
            ]);
        } catch (RouteNotFoundException) {
            return '';
        }

        return $twig->render('@YiggleHive/account/_link.html.twig', [
            'url' => $url,
        ]);
    }
}
