<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Form\Type;

use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Submission\Application\Capacity\CapacityService;
use Yiggle\Hive\Submission\Domain\Model\FormCapacities;

/**
 * They stay visible with "– Full" after their label but cannot be chosen; the server refuses them whatever is posted.
 *
 * @internal
 */
final readonly class FullOptionChoices
{
    public function __construct(
        private ?CapacityService $capacity = null,
        private ?TranslatorInterface $translator = null,
    ) {
    }

    /**
     * @return array<string, list<string>> full option values per field name
     */
    public function of(Step $step): array
    {
        return $this->capacity?->fullOptions($step->getForm())[$step->getUuid()] ?? [];
    }

    /**
     * Per row field name.
     *
     * @param array<string, list<string>> $full full option values per field of the step
     * @return array<string, list<string>>
     */
    public function inRows(array $full, string $group): array
    {
        $prefix = FormCapacities::rowField($group, '');
        $rows = [];
        foreach ($full as $key => $values) {
            if (str_starts_with((string) $key, $prefix)) {
                $rows[substr((string) $key, \strlen($prefix))] = $values;
            }
        }

        return $rows;
    }

    /**
     * @param array<string, mixed> $fieldOptions
     * @param list<string> $full
     * @return array<string, mixed>
     */
    public function labelAndRefuse(array $fieldOptions, array $full): array
    {
        if ($full === []) {
            return $fieldOptions;
        }
        $isFull = array_fill_keys($full, true);
        $suffix = $this->translator?->trans('yiggle_hive.submission.capacity.option_full_label', [], 'yiggle_hive') ?? 'Full';
        $fieldOptions['choice_label'] = static fn (mixed $choice, string $label, string $value): string => isset($isFull[$value]) ? $label . ' – ' . $suffix : $label;
        $fieldOptions['constraints'][] = new Assert\Callback(function (mixed $value, ExecutionContextInterface $context) use ($isFull): void {
            if (self::choosesFull($value, $isFull)) {
                $context->addViolation($this->translator?->trans('yiggle_hive.submission.capacity.option_full', [], 'yiggle_hive') ?? 'This option is full.');
            }
        });

        return $fieldOptions;
    }

    /**
     * @param array<string, true> $isFull
     */
    private static function choosesFull(mixed $value, array $isFull): bool
    {
        foreach (\is_array($value) ? $value : [$value] as $chosen) {
            if (\is_scalar($chosen) && isset($isFull[(string) $chosen])) {
                return true;
            }
        }

        return false;
    }

    /**
     * Applied last, because the condition options rebuild the choice attributes.
     *
     * @param array<string, mixed> $options
     * @param list<string> $full
     * @return array<string, mixed>
     */
    public function disable(array $options, array $full): array
    {
        if ($full === []) {
            return $options;
        }

        $attributes = $options['choice_attr'] ?? [];
        $options['choice_attr'] = static function (mixed $choice, string $label, string $value) use ($attributes, $full): array {
            $attr = \is_callable($attributes) ? $attributes($choice, $label, $value) : ($attributes[$label] ?? []);
            if (\in_array($value, $full, true)) {
                $attr['disabled'] = 'disabled';
            }

            return \is_array($attr) ? $attr : [];
        };

        return $options;
    }
}
