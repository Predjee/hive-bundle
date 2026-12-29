<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Admin;

use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Submission\Application\PersonNameFields;

/**
 * @internal
 */
final readonly class PersonNameSubmissionListColumn implements SubmissionListColumnInterface
{
    #[\Override]
    public function columns(array $submissions, string $locale): array
    {
        $fieldsByForm = [];
        $columns = [];
        foreach ($submissions as $submission) {
            $form = $submission->getForm();
            $fields = $fieldsByForm[$form->getUuid()] ??= self::nameFields($form);
            $data = $submission->getData();
            $name = PersonNameFields::written(array_map(static fn (array $field): mixed => \is_array($data[$field['step']] ?? null) ? $data[$field['step']][$field['name']] ?? null : null, $fields));
            if ($name !== null) {
                $columns[$submission->getUuid()] = [
                    'name' => $name,
                ];
            }
        }

        return $columns;
    }

    /**
     * @return list<array{step: string, name: string, type: string, role: mixed}>
     */
    private static function nameFields(FormInterface $form): array
    {
        $fields = [];
        foreach ($form->formSteps()->ordered() as $step) {
            foreach ($step->getStepFields() as $stepField) {
                $field = $stepField->getField();
                $fields[] = [
                    'step' => $step->getUuid(),
                    'name' => $field->getName(),
                    'type' => $field->getType(),
                    'role' => $field->getConfig()['role'] ?? null,
                ];
            }
        }

        return array_map(static fn (int $position): array => $fields[$position], PersonNameFields::among($fields));
    }
}
