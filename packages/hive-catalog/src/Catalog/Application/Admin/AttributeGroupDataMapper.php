<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin;

use Yiggle\Hive\Catalog\Application\Admin\Input\AttributeGroupInput;
use Yiggle\Hive\Catalog\Domain\Model\AttributeGroup;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Model\Code;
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
    public function create(AttributeGroupInput $input, string $locale): AttributeGroup
    {
        $labels = SetupFields::label(Labels::of([]), $locale, $input->label, 'label');
        $code = Code::chosen($input->code, $labels, fn (string $code): bool => $this->groups->getByCode($code) instanceof AttributeGroup);
        $group = AttributeGroup::create($code, $labels);
        $this->apply($group, $input, $locale);

        return $group;
    }

    /**
     * @throws CatalogRuleViolation
     */
    public function apply(AttributeGroup $group, AttributeGroupInput $input, string $locale): void
    {
        $group->relabel(SetupFields::label($group->getLabels(), $locale, $input->label, 'label'));
        if ($input->position !== null) {
            $group->moveTo($input->position);
        }
        if (SetupFields::given($input->externalId)) {
            $group->identifyExternally(SetupFields::text($input->externalId));
        }
    }
}
