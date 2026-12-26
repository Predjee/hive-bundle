<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Domain\FieldType;

use Yiggle\Hive\Shared\Domain\Types;

/**
 * The site works the answer out from the answers before it, and ignores what is posted: visitors see it, rules, mails, exports and prices use it.
 *
 * @phpstan-import-type Config from Types
 * @api
 */
interface CalculatedFieldTypeInterface
{
    /**
     * Asked often, so keep it quick: every step, every change of the price and every mail works it out again.
     *
     * @param Config                              $config
     * @param array<string, array<string, mixed>> $answers the shown answers so far, by step uuid and field name; inside a repeatable group
     *                                                      the row's own are under `ConditionFieldReference::CURRENT_ROW`
     */
    public function calculate(array $config, array $answers): mixed;
}
