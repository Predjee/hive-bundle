<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Admin;

use Yiggle\Hive\Form\Application\Admin\Structure\FieldCapabilityRules;
use Yiggle\Hive\Form\Application\Admin\Structure\FieldNameRules;
use Yiggle\Hive\Form\Application\Admin\Structure\FormKindRules;
use Yiggle\Hive\Form\Application\Validation\InvalidFormDefinition;
use Yiggle\Hive\Form\Domain\Model\FormInterface;

/**
 * The builder only offers valid choices, so these catch a request that bypasses it: names in the input, then the
 * form's kind and what each field type offers.
 *
 * @internal
 */
final readonly class FormStructureRules
{
    public function __construct(
        private FieldCapabilityRules $capabilities,
        private FormKindRules $kinds = new FormKindRules(),
    ) {
    }

    /**
     * @param list<StepInput> $stepInputs
     *
     * @throws InvalidFormDefinition
     */
    public function assertInput(array $stepInputs): void
    {
        FieldNameRules::assert($stepInputs);
    }

    /**
     * @throws InvalidFormDefinition
     */
    public function assertKindRules(FormInterface $form): void
    {
        $this->kinds->assert($form);
    }

    /**
     * @throws InvalidFormDefinition
     */
    public function assertFieldCapabilities(FormInterface $form): void
    {
        $this->capabilities->assert($form);
    }
}
