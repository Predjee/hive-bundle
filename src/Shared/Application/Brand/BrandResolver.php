<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Brand;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Yiggle\Hive\Shared\Domain\Brand\Brand;
use Yiggle\Hive\Shared\Domain\Brand\BrandContext;
use Yiggle\Hive\Shared\Domain\Brand\BrandDefaults;

/**
 * Lays the sources over the defaults, a later one winning: the configuration, the providers from the lowest priority
 * to the highest, and, except on an invoice, what the form's editor set.
 *
 * @internal
 */
final readonly class BrandResolver
{
    /**
     * @param iterable<BrandProviderInterface> $providers highest priority first
     */
    public function __construct(
        private ConfiguredBrand $configured,
        #[AutowireIterator(BrandProviderInterface::TAG)]
        private iterable $providers = [],
    ) {
    }

    public function resolve(BrandContext $context): Brand
    {
        $brand = BrandDefaults::brand()->withOverrides($this->configured->overrides());
        foreach (array_reverse([...$this->providers]) as $provider) {
            $brand = $brand->withOverrides($provider->overrides($context));
        }

        return $context->channel->readsTheForm() ? $brand->withOverrides($context->formBrand->forOneForm()) : $brand;
    }
}
