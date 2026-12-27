<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Infrastructure\Sulu;

use Yiggle\Hive\Form\Application\Pricing\TaxRateLabels;

/**
 * @internal
 */
final readonly class FixedAmountTaxValuesProvider
{
    public function __construct(
        private TaxRateLabels $labels,
    ) {
    }

    /**
     * @return list<array{name: string, title: string}>
     */
    public function getValues(): array
    {
        $values = [];
        foreach ($this->labels->of() as $name => $title) {
            $values[] = [
                'name' => (string) $name,
                'title' => $title,
            ];
        }

        return $values;
    }
}
