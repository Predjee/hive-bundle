<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Metadata;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RequestStack;
use Yiggle\Hive\Catalog\Application\AttributeType\AttributeTypeRegistry;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Repository\AttributeRepositoryInterface;

/**
 * Every property as "Tab › Property", grouped by tab in tab order.
 *
 * @internal
 */
final readonly class PropertyValuesProvider
{
    public function __construct(
        private AttributeRepositoryInterface $attributes,
        private AttributeTypeRegistry $types,
        private RequestStack $requestStack,
        #[Autowire(param: 'kernel.default_locale')]
        private string $defaultLocale,
    ) {
    }

    /**
     * @return list<array{name: string, title: string}>
     */
    public function getValues(): array
    {
        return $this->values(static fn (): bool => true);
    }

    /**
     * Valued by code instead of id.
     *
     * @return list<array{name: string, title: string}>
     */
    public function codeValues(): array
    {
        return $this->values(static fn (): bool => true, static fn (Attribute $attribute): string => $attribute->getCode()->value);
    }

    /**
     * Only properties whose kind variants can vary in.
     *
     * @return list<array{name: string, title: string}>
     */
    public function axisValues(): array
    {
        return $this->values(fn (Attribute $attribute): bool => $this->types->has($attribute->getType()) && $this->types->get($attribute->getType())->canBeAxis());
    }

    /**
     * Only properties of these kinds.
     *
     * @param list<string> $kinds
     *
     * @return list<array{name: string, title: string}>
     */
    public function ofKinds(array $kinds): array
    {
        return $this->values(static fn (Attribute $attribute): bool => \in_array($attribute->getType(), $kinds, true));
    }

    /**
     * @param \Closure(Attribute): bool        $offered
     * @param (\Closure(Attribute): string)|null $name    the value, the id by default
     *
     * @return list<array{name: string, title: string}>
     */
    private function values(\Closure $offered, ?\Closure $name = null): array
    {
        $locale = $this->requestStack->getMainRequest()?->getLocale() ?? $this->defaultLocale;
        $attributes = array_values(array_filter($this->attributes->all(), $offered));
        $label = static fn (Attribute $attribute): string => ($attribute->getGroup()->getLabels()->in($locale) ?? $attribute->getGroup()->getLabels()->first())
            . ' › ' . ($attribute->getLabels()->in($locale) ?? $attribute->getLabels()->first());
        usort($attributes, static fn (Attribute $a, Attribute $b): int => [$a->getGroup()->getPosition(), $label($a)] <=> [$b->getGroup()->getPosition(), $label($b)]);

        $name ??= static fn (Attribute $attribute): string => $attribute->getId();

        return array_map(static fn (Attribute $attribute): array => [
            'name' => $name($attribute),
            'title' => $label($attribute),
        ], $attributes);
    }
}
