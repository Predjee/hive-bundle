<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\UserInterface\Twig;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Environment;
use Twig\Error\RuntimeError;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;
use Yiggle\Hive\Account\Application\Login\ReturnPath;
use Yiggle\Hive\Account\Application\Section\AccountSections;
use Yiggle\Hive\Account\UserInterface\Controller\Website\AccountPageController;
use Yiggle\Hive\Account\UserInterface\Controller\Website\AccountPartController;

/**
 * `hive_account_link()` for the site's header, and `hive_account_part()` to make a page of the site the account. Both say the same to
 * everybody, so the page around them can be cached.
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
        private readonly AccountSections $sections,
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
            new TwigFunction('hive_account_part', $this->part(...), [
                'needs_environment' => true,
                'is_safe' => ['html'],
            ]),
            new TwigFunction('hive_account_url', $this->url(...)),
        ];
    }

    /**
     * Nothing at a host that does not load the bundle's website routes.
     */
    public function link(Environment $twig): string
    {
        $url = $this->url();

        return $url === null ? '' : $twig->render('@YiggleHive/account/_link.html.twig', [
            'url' => $url,
        ]);
    }

    /**
     * @param string $part `login`, or the slug of a section, such as `orders`
     */
    public function part(Environment $twig, string $part): string
    {
        $known = [AccountPartController::LOGIN, ...$this->sections->slugs()];
        if (! \in_array($part, $known, true)) {
            throw new RuntimeError(\sprintf('The account has no part "%s". It has: %s.', $part, implode(', ', $known)));
        }
        $url = $this->generate(AccountPartController::ROUTE, [
            'slug' => $part,
            ReturnPath::KEY => $this->requests->getMainRequest()?->getPathInfo(),
        ]);

        return $url === null ? '' : $twig->render('@YiggleHive/account/_frame.html.twig', [
            'part' => $part,
            'url' => $url,
            'account' => $this->url(),
        ]);
    }

    /**
     * Of the account, a section or one thing in it. Null at a host without the bundle's website routes.
     */
    public function url(?string $slug = null, ?string $item = null): ?string
    {
        return $slug === null ? $this->generate(AccountPageController::ROUTE) : $this->generate(AccountPageController::SECTION, [
            'slug' => $slug,
            'item' => $item,
        ]);
    }

    /**
     * @param array<string, string|null> $parameters
     */
    private function generate(string $route, array $parameters = []): ?string
    {
        try {
            return $this->routes->generate($route, $parameters + [
                '_locale' => $this->requests->getCurrentRequest()?->getLocale() ?? $this->defaultLocale,
            ]);
        } catch (RouteNotFoundException) {
            return null;
        }
    }
}
