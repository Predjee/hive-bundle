<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin;

use Yiggle\Hive\Catalog\Domain\Model\AttributeGroup;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Model\Labels;
use Yiggle\Hive\Catalog\Domain\Repository\AttributeGroupRepositoryInterface;

/**
 * @internal
 */
final readonly class AttributeGroupDataMapper
{
    public function __construct(
        private AttributeGroupRepositoryInterface $groups,
    ) {
    }

    /**
     * @throws CatalogRuleViolation
     */
    public function create(AdminInput $input): AttributeGroup
    {
        $labels = $input->labels('label', Labels::of([]));
        $code = CodeInput::new($input, $labels, fn (string $code): bool => $this->groups->getByCode($code) instanceof AttributeGroup);
        $group = AttributeGroup::create($code, Labels::required($labels->all()));
        $this->apply($group, $input);

        return $group;
    }

    /**
     * @throws CatalogRuleViolation
     */
    public function apply(AttributeGroup $group, AdminInput $input): void
    {
        $group->relabel($input->labels('label', $group->getLabels()));
        if ($input->has('position')) {
            $group->moveTo((int) $input->string('position'));
        }
        if ($input->has('externalId')) {
            $group->identifyExternally($input->string('externalId'));
        }
    }
}
