<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\AttributeType;

use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;
use Symfony\Contracts\Service\ServiceProviderInterface;
use Yiggle\Hive\Catalog\Domain\AttributeType\AsAttributeType;
use Yiggle\Hive\Catalog\Domain\AttributeType\AttributeTypeInterface;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;

/**
 * @internal
 */
final readonly class AttributeTypeRegistry
{
    /**
     * @param ServiceProviderInterface<AttributeTypeInterface> $types
     */
    public function __construct(
        #[AutowireLocator(AsAttributeType::TAG, indexAttribute: 'key')]
        private ServiceProviderInterface $types,
    ) {
    }

    /**
     * @throws CatalogRuleViolation
     */
    public function get(string $key): AttributeTypeInterface
    {
        if (! $this->types->has($key)) {
            throw CatalogRuleViolation::because('yiggle_hive.catalog.error.unknown_type', [
                '{type}' => $key,
            ]);
        }

        return $this->types->get($key);
    }

    public function has(string $key): bool
    {
        return $this->types->has($key);
    }

    /**
     * @return array<string, AttributeTypeInterface> by key
     */
    public function all(): array
    {
        $types = [];
        foreach (array_keys($this->types->getProvidedServices()) as $key) {
            $types[$key] = $this->types->get($key);
        }

        return $types;
    }
}
