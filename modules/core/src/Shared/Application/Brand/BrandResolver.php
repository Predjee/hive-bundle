<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Brand;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Yiggle\Hive\Shared\Domain\Brand\Brand;
use Yiggle\Hive\Shared\Domain\Brand\BrandContext;
use Yiggle\Hive\Shared\Domain\Brand\BrandDefaults;
use Yiggle\Hive\Shared\Domain\Brand\HouseStyleRepositoryInterface;

/**
 * Lays the sources over the defaults, a later one winning: the configuration, the providers from the lowest priority
 * to the highest, the house style an editor set, and, except on an invoice, what the form's editor set.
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
        private HouseStyleRepositoryInterface $houseStyle,
        #[AutowireIterator(BrandProviderInterface::class)]
        private iterable $providers = [],
    ) {
    }

    public function resolve(BrandContext $context): Brand
    {
        $brand = $this->beneathTheHouseStyle($context);
        $houseStyle = $this->houseStyle->find();
        if ($houseStyle !== null) {
            $brand = $brand->withOverrides($houseStyle->overrides($this->configured->fonts()));
        }

        if (! $context->channel->readsTheForm()) {
            return $brand;
        }

        return $brand->withOverrides($this->configured->look($context->look))->withOverrides($context->formBrand->forOneForm());
    }

    /**
     * What an empty field of the house style falls back to.
     */
    public function beneathTheHouseStyle(BrandContext $context): Brand
    {
        $brand = BrandDefaults::brand()->withOverrides($this->configured->overrides());
        foreach (array_reverse([...$this->providers]) as $provider) {
            $brand = $brand->withOverrides($provider->overrides($context));
        }

        return $brand;
    }
}
