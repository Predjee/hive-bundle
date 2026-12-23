<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin;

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
    public function apply(Attribute $attribute, AdminInput $input): void
    {
        $rows = array_values(array_filter($input->array('choices'), is_array(...)));
        if (\count($rows) > self::MAX_CHOICES) {
            throw CatalogRuleViolation::because('yiggle_hive.catalog.error.too_many_choices', [
                '{max}' => self::MAX_CHOICES,
            ]);
        }

        $existing = [];
        foreach ($attribute->getChoices() as $choice) {
            $existing[$choice->getCode()] = $choice;
        }
        $kept = $this->offer($attribute, $rows, $existing, $input->locale());
        foreach ($existing as $code => $choice) {
            if (! \in_array($code, $kept, true)) {
                $this->withdraw($attribute, $choice);
            }
        }
        $attribute->orderChoices($kept);
    }

    /**
     * @param list<array<array-key, mixed>>  $rows
     * @param array<string, AttributeOption> $existing by code
     *
     * @return list<string> the codes of the choices offered, in order
     */
    private function offer(Attribute $attribute, array $rows, array $existing, string $locale): array
    {
        $kept = [];
        foreach ($rows as $row) {
            $choice = AdminInput::of($row, $locale);
            $current = $existing[(string) $choice->string('code')] ?? null;
            $labels = $choice->labels('label', $current?->getLabels() ?? Labels::of([]));
            $code = $current === null
                ? CodeInput::new($choice, Labels::required($labels->all()), static fn (string $code): bool => isset($existing[$code]) || \in_array($code, $kept, true))
                : Code::of($current->getCode());
            $attribute->offerChoice($code, $labels);
            $kept[] = $code->value;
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
            throw CatalogRuleViolation::because('yiggle_hive.catalog.error.choice_in_use', [
                '{choice}' => $choice->getLabels()->first(),
                '{count}' => $count,
            ]);
        }
        $attribute->withdrawChoice($choice);
    }
}
