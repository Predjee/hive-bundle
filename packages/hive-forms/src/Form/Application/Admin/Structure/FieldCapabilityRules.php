<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Admin\Structure;

use Yiggle\Hive\Form\Application\Validation\FormLocation;
use Yiggle\Hive\Form\Application\Validation\InvalidFormDefinition;
use Yiggle\Hive\Form\Domain\FieldType\FieldRole;
use Yiggle\Hive\Form\Domain\FieldType\FieldTypeHandlerInterface;
use Yiggle\Hive\Form\Domain\FieldType\FieldTypeRegistryInterface;
use Yiggle\Hive\Form\Domain\FieldType\OptionSourceFieldTypeInterface;
use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\FormInterface;

/**
 * A role or a list of options only on a field whose type offers it, so readers can trust the config.
 *
 * @internal
 */
final readonly class FieldCapabilityRules
{
    public function __construct(
        private FieldTypeRegistryInterface $fieldTypes,
    ) {
    }

    /**
     * @throws InvalidFormDefinition
     */
    public function assert(FormInterface $form): void
    {
        foreach (PlacedFields::of($form) as [$step, $stepField, $field]) {
            if (! $this->fieldTypes->has($field->getType())) {
                continue;
            }
            $problem = self::problem($field, $this->fieldTypes->get($field->getType()));
            if ($problem !== null) {
                throw new InvalidFormDefinition(\sprintf($problem, PlacedFields::label($field)), location: FormLocation::of($step->getUuid(), $stepField->getUuid()));
            }
        }
    }

    /**
     * A role the type does not hold, or a list of options a type without option sources would ignore.
     */
    private static function problem(Field $field, FieldTypeHandlerInterface $type): ?string
    {
        $config = $field->getConfig();
        $role = FieldRole::fromConfig($config['role'] ?? null);
        if ($role !== null && ! \in_array($role, $type->getFieldRoles(), true)) {
            return 'The field "%s" cannot be used for these details.';
        }
        if (\is_string($config['optionSource'] ?? null) && $config['optionSource'] !== '' && ! $type instanceof OptionSourceFieldTypeInterface) {
            return 'The field "%s" cannot take its options from a list.';
        }

        return null;
    }
}
