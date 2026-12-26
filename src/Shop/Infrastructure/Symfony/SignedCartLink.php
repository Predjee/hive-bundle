<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Symfony;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\UriSigner;
use Yiggle\Hive\Shared\Application\Url\WebsitePathsInterface;
use Yiggle\Hive\Shop\Application\Cart\Later\CartLinkInterface;
use Yiggle\Hive\Shop\Domain\Model\Cart;

/**
 * @internal
 */
final readonly class SignedCartLink implements CartLinkInterface
{
    public function __construct(
        private WebsitePathsInterface $paths,
        #[Autowire(service: 'yiggle_hive.uri_signer')]
        private UriSigner $signer,
    ) {
    }

    #[\Override]
    public function to(Cart $cart, string $site, string $locale): string
    {
        return $site . $this->signer->sign($this->paths->path(self::ROUTE, [
            '_locale' => $locale,
            'id' => $cart->getId(),
        ]), new \DateInterval(\sprintf('P%dD', self::DAYS)));
    }

    #[\Override]
    public function isOurs(string $address): bool
    {
        return $this->signer->check($address);
    }
}
