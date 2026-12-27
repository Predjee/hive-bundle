<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Symfony;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\UriSigner;
use Yiggle\Hive\Shared\Application\Url\WebsitePathsInterface;
use Yiggle\Hive\Shop\Application\Website\SignedPathsInterface;

/**
 * @internal
 */
final readonly class SignedPaths implements SignedPathsInterface
{
    public function __construct(
        private WebsitePathsInterface $paths,
        #[Autowire(service: 'yiggle_hive.uri_signer')]
        private UriSigner $signer,
    ) {
    }

    #[\Override]
    public function path(string $route, array $parameters, int $days): string
    {
        return $this->signer->sign($this->paths->path($route, $parameters), new \DateInterval(\sprintf('P%dD', $days)));
    }

    #[\Override]
    public function isOurs(string $address): bool
    {
        return $this->signer->check($address);
    }
}
