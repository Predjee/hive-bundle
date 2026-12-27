<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Infrastructure\Sulu\Admin;

use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\FieldConfig;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Repository\FormRepositoryInterface;

/**
 * A registration, or every row of one of the repeatable groups.
 *
 * @internal
 */
final readonly class PlaceUnitValuesProvider
{
    public const string REGISTRATION = 'registration';

    public function __construct(
        private FormRepositoryInterface $forms,
        private RequestStack $requestStack,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * @return list<array{name: string, title: string}>
     */
    public function getValues(): array
    {
        $values = [[
            'name' => self::REGISTRATION,
            'title' => $this->translator->trans('yiggle_hive.form.place_unit_registration', [], 'admin'),
        ]];
        $id = $this->requestStack->getMainRequest()?->query->get('id');
        $form = \is_string($id) && $id !== '' ? $this->forms->findByUuid($id) : null;
        if ($form === null) {
            return $values;
        }

        foreach (self::groups($form) as $name => $label) {
            $values[] = [
                'name' => $name,
                'title' => $this->translator->trans('yiggle_hive.form.place_unit_row', [
                    '%group%' => $label,
                ], 'admin'),
            ];
        }

        return $values;
    }

    /**
     * The form's repeatable groups that have fields to repeat, by name with their label.
     *
     * @return array<string, string>
     */
    public static function groups(FormInterface $form): array
    {
        $groups = [];
        foreach ($form->getSteps() as $step) {
            foreach ($step->getStepFields() as $stepField) {
                $field = $stepField->getField();
                if (FieldConfig::of($field->getConfig())->rowFields() !== []) {
                    $groups[$field->getName()] = self::labelOf($field);
                }
            }
        }

        return $groups;
    }

    private static function labelOf(Field $field): string
    {
        return trim($field->getLabel()) !== '' ? $field->getLabel() : $field->getName();
    }
}
