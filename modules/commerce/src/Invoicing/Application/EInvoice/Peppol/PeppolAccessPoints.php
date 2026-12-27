<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\EInvoice\Peppol;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;
use Symfony\Contracts\Service\ServiceProviderInterface;

/**
 * The configured access point, while Peppol is on.
 *
 * @internal
 */
final readonly class PeppolAccessPoints
{
    /**
     * @param ServiceProviderInterface<PeppolAccessPointInterface> $accessPoints
     */
    public function __construct(
        #[AutowireLocator(AsPeppolAccessPoint::TAG, indexAttribute: 'alias')]
        private ServiceProviderInterface $accessPoints,
        #[Autowire(param: 'yiggle_hive.commerce.invoices.peppol.enabled')]
        private bool $enabled,
        #[Autowire(param: 'yiggle_hive.commerce.invoices.peppol.access_point')]
        private string $alias,
    ) {
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function alias(): string
    {
        return $this->alias;
    }

    public function isKnown(): bool
    {
        return $this->accessPoints->has($this->alias);
    }

    /**
     * Null while Peppol is off.
     */
    public function current(): ?PeppolAccessPointInterface
    {
        if (! $this->enabled) {
            return null;
        }
        if (! $this->isKnown()) {
            throw new \LogicException(\sprintf('No Peppol access point "%s"; tag one with #[AsPeppolAccessPoint].', $this->alias));
        }

        return $this->accessPoints->get($this->alias);
    }
}
