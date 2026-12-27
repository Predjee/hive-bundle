<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Metadata;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RequestStack;
use Yiggle\Hive\Catalog\Domain\Model\AttributeGroup;
use Yiggle\Hive\Catalog\Domain\Repository\AttributeGroupRepositoryInterface;

/**
 * The tabs a property can be on, in their order.
 *
 * @internal
 */
final readonly class TabValuesProvider
{
    public function __construct(
        private AttributeGroupRepositoryInterface $groups,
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
        $locale = $this->requestStack->getMainRequest()?->getLocale() ?? $this->defaultLocale;
        $groups = $this->groups->all();
        usort($groups, static fn (AttributeGroup $a, AttributeGroup $b): int => $a->getPosition() <=> $b->getPosition());

        return array_map(static fn (AttributeGroup $group): array => [
            'name' => $group->getId(),
            'title' => $group->getLabels()->in($locale) ?? $group->getLabels()->first(),
        ], $groups);
    }
}
