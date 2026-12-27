<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\UserInterface\Admin\Resource;

use Yiggle\Hive\Form\Domain\Model\StepField;

/**
 * The field type's settings sit next to the step field's own keys, as the builder edits them.
 *
 * @internal
 */
final readonly class StepFieldResource implements \JsonSerializable
{
    /**
     * @param array<string, mixed> $values
     */
    private function __construct(
        private array $values,
    ) {
    }

    public static function fromEntity(StepField $stepField): self
    {
        $field = $stepField->getField();

        return new self([
            'id' => $stepField->getUuid(),
            'type' => $field->getType(),
            'name' => $field->getName(),
            'label' => $field->getLabel(),
            'width' => $stepField->getWidth(),
            'required' => $stepField->isRequired(),
            'includeInAdminMail' => $stepField->isIncludeInAdminMail(),
            'includeInCustomerMail' => $stepField->isIncludeInCustomerMail(),
            ...$field->getConfig(),
            'conditions' => $stepField->getConditions()?->toArray(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    #[\Override]
    public function jsonSerialize(): array
    {
        return $this->values;
    }
}
