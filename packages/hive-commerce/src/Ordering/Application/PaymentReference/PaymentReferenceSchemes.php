<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\PaymentReference;

use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;
use Symfony\Contracts\Service\ServiceProviderInterface;

/**
 * @internal
 */
final readonly class PaymentReferenceSchemes
{
    /**
     * @param ServiceProviderInterface<PaymentReferenceSchemeInterface> $schemes
     */
    public function __construct(
        #[AutowireLocator(AsPaymentReferenceScheme::TAG, indexAttribute: 'alias')]
        private ServiceProviderInterface $schemes,
    ) {
    }

    public function has(string $alias): bool
    {
        return $this->schemes->has($alias);
    }

    /**
     * @throws \InvalidArgumentException
     */
    public function get(string $alias): PaymentReferenceSchemeInterface
    {
        if (! $this->schemes->has($alias)) {
            throw new \InvalidArgumentException(\sprintf('Unknown payment reference scheme "%s".', $alias));
        }

        return $this->schemes->get($alias);
    }

    /**
     * @return array<string, PaymentReferenceSchemeInterface>
     */
    public function all(): array
    {
        $schemes = [];
        foreach (array_keys($this->schemes->getProvidedServices()) as $alias) {
            $schemes[$alias] = $this->schemes->get($alias);
        }

        return $schemes;
    }
}
