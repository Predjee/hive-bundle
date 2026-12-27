<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin;

use Yiggle\Hive\Catalog\Application\Admin\Input\ChoiceInput;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\AttributeOption;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Model\Code;
use Yiggle\Hive\Catalog\Domain\Model\Labels;

/**
 * The choices of a property from its form: in the order given, labelled in the form's locale; a choice left out goes.
 *
 * @internal
 */
final readonly class AttributeChoicesMapper
{
    public const int MAX_CHOICES = 500;

    public function __construct(
        private CatalogUsageInterface $usage,
    ) {
    }

    /**
     * @throws CatalogRuleViolation
     */
    /**
     * @param list<ChoiceInput> $rows in order
     */
    public function apply(Attribute $attribute, array $rows, string $locale): void
    {
        if (\count($rows) > self::MAX_CHOICES) {
            throw CatalogRuleViolation::at('choices', 'yiggle_hive.catalog.error.too_many_choices', [
                '{max}' => self::MAX_CHOICES,
            ]);
        }

        $existing = [];
        foreach ($attribute->getChoices() as $choice) {
            $existing[$choice->getCode()] = $choice;
        }
        $kept = $this->offer($attribute, $rows, $existing, $locale);
        foreach (array_diff_key($existing, array_flip($kept)) as $choice) {
            $this->withdraw($attribute, $choice);
        }
        $attribute->orderChoices($kept);
    }

    /**
     * @param list<ChoiceInput>              $rows
     * @param array<string, AttributeOption> $existing by code
     *
     * @return list<string> the codes of the choices offered, in order
     */
    private function offer(Attribute $attribute, array $rows, array $existing, string $locale): array
    {
        $kept = [];
        $taken = [];
        foreach ($rows as $row) {
            $current = $existing[(string) SetupFields::text($row->code)] ?? null;
            $labels = SetupFields::label($current?->getLabels() ?? Labels::of([]), $locale, $row->label, 'choices');
            $code = $current === null
                ? Code::chosenForChoice($row->code, $labels, static fn (string $code): bool => isset($existing[$code]) || isset($taken[$code]))
                : Code::ofChoice($current->getCode());
            $attribute->offerChoice($code, $labels);
            $kept[] = $code->value;
            $taken[$code->value] = true;
        }

        return $kept;
    }

    /**
     * @throws CatalogRuleViolation
     */
    private function withdraw(Attribute $attribute, AttributeOption $choice): void
    {
        $count = $this->usage->productsChoosing($choice);
        if ($count > 0) {
            throw CatalogRuleViolation::at('choices', 'yiggle_hive.catalog.error.choice_in_use', [
                '{choice}' => $choice->getLabels()->first(),
                '{count}' => $count,
            ]);
        }
        $attribute->withdrawChoice($choice);
    }
}
