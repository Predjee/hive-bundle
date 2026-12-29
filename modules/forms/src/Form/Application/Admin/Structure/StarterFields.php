<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Admin\Structure;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Application\Kind\StarterField;
use Yiggle\Hive\Form\Application\Locale\FormLocale;
use Yiggle\Hive\Form\Domain\Condition\ConditionFieldReference;
use Yiggle\Hive\Form\Domain\Condition\ConditionOperator;
use Yiggle\Hive\Form\Domain\Condition\ConditionRule;
use Yiggle\Hive\Form\Domain\Condition\ConditionSet;
use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Form\Domain\Model\StepField;

/**
 * Places the fields a new form starts with, in the form's language.
 *
 * @internal
 */
final readonly class StarterFields
{
    private const string DOMAIN = 'yiggle_hive';

    public function __construct(
        private TranslatorInterface $translator,
        private FormLocale $locale,
    ) {
    }

    /**
     * @param array<string, Step> $steps by the key the fields name
     * @param list<StarterField> $fields
     */
    public function place(Form $form, array $steps, array $fields): void
    {
        $locale = $this->locale->of($form);
        foreach ($fields as $position => $starter) {
            $steps[$starter->step]->addStepField($this->field($steps[$starter->step], $starter, $locale)->placeAt($position));
        }
    }

    public function text(Form $form, string $textOrKey): string
    {
        return $this->translator->trans($textOrKey, [], self::DOMAIN, $this->locale->of($form));
    }

    /**
     * The name of the field that asks where the confirmation goes.
     *
     * @param list<StarterField> $fields
     */
    public static function emailOf(array $fields): ?string
    {
        return array_find($fields, static fn (StarterField $field): bool => $field->type === CoreFieldType::EMAIL)?->name;
    }

    /**
     * The questions of a group have labels of their own.
     *
     * @param array<string, mixed> $config
     *
     * @return array<string, mixed>
     */
    private function inWords(array $config, string $locale): array
    {
        array_walk_recursive($config, function (mixed &$value, string|int $setting) use ($locale): void {
            if (\is_string($value) && \in_array($setting, ['label', 'rowLabel', 'addLabel', 'removeLabel'], true)) {
                $value = $this->translator->trans($value, [], self::DOMAIN, $locale);
            }
        });

        return $config;
    }

    private function field(Step $step, StarterField $starter, string $locale): StepField
    {
        $field = new Field();
        $field->rename($starter->name);
        $field->relabel($this->translator->trans($starter->label, [], self::DOMAIN, $locale));
        $field->changeType($starter->type);
        $field->configure($this->inWords($starter->config, $locale));
        $placed = new StepField($step, $field)->makeRequired($starter->placement->required)->resize($starter->placement->width);

        return $starter->placement->shownWith === null ? $placed : $placed->showWhen(new ConditionSet(rules: [
            new ConditionRule(new ConditionFieldReference($step->getUuid(), $starter->placement->shownWith), ConditionOperator::IsChecked),
        ]));
    }
}
