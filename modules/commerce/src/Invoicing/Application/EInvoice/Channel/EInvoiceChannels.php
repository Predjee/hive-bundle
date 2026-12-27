<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\EInvoice\Channel;

use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;
use Symfony\Contracts\Service\ServiceProviderInterface;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceDeliveryFailed;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceDocument;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceRoute;

/**
 * The channels by alias, asked in order of priority.
 *
 * @internal
 */
final readonly class EInvoiceChannels
{
    /**
     * @param ServiceProviderInterface<EInvoiceChannelInterface> $channels
     */
    public function __construct(
        #[AutowireLocator(AsEInvoiceChannel::TAG, indexAttribute: 'alias')]
        private ServiceProviderInterface $channels,
    ) {
    }

    /**
     * Null when no channel reaches the buyer.
     *
     * @throws EInvoiceDeliveryFailed when a channel could not look the buyer up
     */
    public function route(EInvoiceDocument $document): ?EInvoiceRoute
    {
        foreach (array_keys($this->channels->getProvidedServices()) as $alias) {
            $route = $this->channels->get($alias)->reach($document);
            if ($route !== null) {
                return $route;
            }
        }

        return null;
    }

    public function get(string $alias): EInvoiceChannelInterface
    {
        if (! $this->channels->has($alias)) {
            throw new \InvalidArgumentException(\sprintf('Unknown e-invoice channel "%s".', $alias));
        }

        return $this->channels->get($alias);
    }
}
