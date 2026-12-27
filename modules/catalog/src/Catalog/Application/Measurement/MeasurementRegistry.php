<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Measurement;

use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;
use Symfony\Contracts\Service\ServiceProviderInterface;
use Yiggle\Hive\Catalog\Domain\Measurement\AsMeasurementFamily;
use Yiggle\Hive\Catalog\Domain\Measurement\MeasurementFamilyInterface;
use Yiggle\Hive\Catalog\Domain\Measurement\Unit;

/**
 * @internal
 */
final readonly class MeasurementRegistry implements MeasurementUnitsInterface
{
    /**
     * @param ServiceProviderInterface<MeasurementFamilyInterface> $families
     */
    public function __construct(
        #[AutowireLocator(AsMeasurementFamily::TAG, indexAttribute: 'key')]
        private ServiceProviderInterface $families,
    ) {
    }

    public function family(string $key): ?MeasurementFamilyInterface
    {
        return $this->families->has($key) ? $this->families->get($key) : null;
    }

    #[\Override]
    public function unit(string $family, string $unit): ?Unit
    {
        foreach ($this->family($family)?->units() ?? [] as $candidate) {
            if ($candidate->code === $unit) {
                return $candidate;
            }
        }

        return null;
    }

    #[\Override]
    public function largest(string $family): ?Unit
    {
        $units = $this->family($family)?->units() ?? [];

        return end($units) ?: null;
    }

    /**
     * @return array<string, MeasurementFamilyInterface> by key
     */
    public function all(): array
    {
        $families = [];
        foreach (array_keys($this->families->getProvidedServices()) as $key) {
            $families[$key] = $this->families->get($key);
        }

        return $families;
    }
}
