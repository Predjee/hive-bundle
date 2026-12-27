<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Twig;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Environment;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;
use Yiggle\Hive\Shop\Application\Withdrawal\WithdrawalFormKind;
use Yiggle\Hive\Shop\Application\Withdrawal\WithdrawalLink;
use Yiggle\Hive\Shop\Domain\Repository\ShopFormsInterface;
use Yiggle\Hive\Shop\UserInterface\Controller\Website\ChangeCartController;
use Yiggle\Hive\Shop\UserInterface\Controller\Website\WishListController;
use Yiggle\Hive\Shop\UserInterface\Website\CartCookie;
use Yiggle\Hive\Shop\UserInterface\Website\CartUrls;
use Yiggle\Hive\Shop\UserInterface\Website\WishCookie;

/**
 * `hive_cart_link()` and `hive_wish_list_link()` for the site's header, `hive_withdrawal_link()` for its footer, and the addresses the cart's own templates use.
 *
 * @internal
 */
final class CartExtension extends AbstractExtension
{
    private const string TEMPLATE = '@YiggleHive/shop/_cart_link.html.twig';

    public function __construct(
        private readonly CartUrls $urls,
        private readonly RequestStack $requestStack,
        private readonly ShopFormsInterface $forms,
        #[Autowire(param: 'kernel.default_locale')]
        private readonly string $defaultLocale,
        #[Autowire(param: 'yiggle_hive.shop.selling')]
        private readonly bool $selling = true,
        #[Autowire(param: 'yiggle_hive.shop.wish_list')]
        private readonly bool $wishes = true,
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
            new TwigFunction('hive_wish_list_link', $this->wishListLink(...), [
                'needs_environment' => true,
                'is_safe' => ['html'],
            ]),
            new TwigFunction('hive_withdrawal_link', $this->withdrawalLink(...), [
                'needs_environment' => true,
                'is_safe' => ['html'],
            ]),
            new TwigFunction('hive_cart_url', fn (): ?string => $this->urls->to($this->locale())),
            new TwigFunction('hive_cart_change_url', fn (): ?string => $this->urls->to($this->locale(), ChangeCartController::ROUTE)),
        ];
    }

    public function link(Environment $twig): string
    {
        $url = $this->selling ? $this->urls->to($this->locale()) : null;

        return $url === null ? '' : $twig->render(self::TEMPLATE, [
            'url' => $url,
            'cookie' => CartCookie::UNITS,
        ]);
    }

    public function wishListLink(Environment $twig): string
    {
        $url = $this->wishes ? $this->urls->to($this->locale(), WishListController::ROUTE) : null;

        return $url === null ? '' : $twig->render('@YiggleHive/shop/_wish_list_link.html.twig', [
            'url' => $url,
            'cookie' => WishCookie::COUNT,
        ]);
    }

    /**
     * Nothing while no withdrawal form is online.
     */
    public function withdrawalLink(Environment $twig): string
    {
        $url = $this->forms->idFor(WithdrawalFormKind::KEY, $this->locale()) === null ? null : $this->urls->to($this->locale(), WithdrawalLink::ROUTE);

        return $url === null ? '' : $twig->render('@YiggleHive/shop/_withdrawal_link.html.twig', [
            'url' => $url,
        ]);
    }

    private function locale(): string
    {
        return $this->requestStack->getCurrentRequest()?->getLocale() ?? $this->defaultLocale;
    }
}
