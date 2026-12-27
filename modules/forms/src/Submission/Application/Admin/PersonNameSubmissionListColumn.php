<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Admin;

use Yiggle\Hive\Form\Domain\FieldType\FieldRole;
use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\FormInterface;

/**
 * @internal
 */
final readonly class PersonNameSubmissionListColumn implements SubmissionListColumnInterface
{
    private const array NAME_ROLES = [FieldRole::FirstName, FieldRole::LastName];

    /**
     * Lowered and without spaces, "-" and "_"; used when no field has a name role, as on forms built before 0.6.
     */
    private const array PART_BY_NAME = [
        'firstname' => 'first',
        'givenname' => 'first',
        'voornaam' => 'first',
        'roepnaam' => 'first',
        'lastname' => 'last',
        'surname' => 'last',
        'familyname' => 'last',
        'achternaam' => 'last',
        'name' => 'full',
        'fullname' => 'full',
        'naam' => 'full',
        'volledigenaam' => 'full',
        'contactname' => 'full',
        'contactpersoon' => 'full',
    ];

    private const array TEXT_TYPES = ['text'];

    #[\Override]
    public function columns(array $submissions, string $locale): array
    {
        $fieldsByForm = [];
        $columns = [];
        foreach ($submissions as $submission) {
            $form = $submission->getForm();
            $fields = $fieldsByForm[$form->getUuid()] ??= self::nameFields($form);
            $name = self::name($fields, $submission->getData());
            if ($name !== null) {
                $columns[$submission->getUuid()] = [
                    'name' => $name,
                ];
            }
        }

        return $columns;
    }

    /**
     * @return list<array{step: string, field: string}> first name before last name
     */
    private static function nameFields(FormInterface $form): array
    {
        $byRole = [];
        foreach ($form->getSteps() as $step) {
            foreach ($step->getStepFields() as $stepField) {
                $field = $stepField->getField();
                $role = FieldRole::fromConfig($field->getConfig()['role'] ?? null);
                if ($role !== null && \in_array($role, self::NAME_ROLES, true)) {
                    $byRole[$role->value] ??= [
                        'step' => $step->getUuid(),
                        'field' => $field->getName(),
                    ];
                }
            }
        }

        $fields = array_values(array_filter(array_map(
            static fn (FieldRole $role): ?array => $byRole[$role->value] ?? null,
            self::NAME_ROLES,
        )));

        return $fields !== [] ? $fields : self::fieldsByName($form);
    }

    /**
     * @return list<array{step: string, field: string}> first and last name, else a full name field
     */
    private static function fieldsByName(FormInterface $form): array
    {
        $byPart = [];
        foreach ($form->formSteps()->ordered() as $step) {
            foreach ($step->getStepFields() as $stepField) {
                $field = $stepField->getField();
                $part = self::partOf($field);
                if ($part !== null) {
                    $byPart[$part] ??= [
                        'step' => $step->getUuid(),
                        'field' => $field->getName(),
                    ];
                }
            }
        }
        $firstAndLast = array_values(array_filter([$byPart['first'] ?? null, $byPart['last'] ?? null]));

        return $firstAndLast !== [] ? $firstAndLast : array_values(array_filter([$byPart['full'] ?? null]));
    }

    /**
     * The part of a person's name a text field asks for, read from its name in English or Dutch.
     */
    private static function partOf(Field $field): ?string
    {
        if (! \in_array($field->getType(), self::TEXT_TYPES, true)) {
            return null;
        }

        return self::PART_BY_NAME[str_replace([' ', '-', '_'], '', mb_strtolower($field->getName()))] ?? null;
    }

    /**
     * @param list<array{step: string, field: string}> $fields
     * @param array<string, mixed> $data
     */
    private static function name(array $fields, array $data): ?string
    {
        $parts = [];
        foreach ($fields as $field) {
            $answer = \is_array($data[$field['step']] ?? null) ? ($data[$field['step']][$field['field']] ?? null) : null;
            if (\is_string($answer) && trim($answer) !== '') {
                $parts[] = trim($answer);
            }
        }

        return $parts === [] ? null : implode(' ', $parts);
    }
}
