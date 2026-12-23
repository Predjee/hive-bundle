<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin;

use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Model\Code;
use Yiggle\Hive\Catalog\Domain\Model\Labels;

/**
 * The code of something new: the one entered, or one made from its label, numbered until it is free.
 *
 * @internal
 */
final class CodeInput
{
    private function __construct()
    {
    }

    /**
     * @param \Closure(string): bool $taken
     *
     * @throws CatalogRuleViolation
     */
    public static function new(AdminInput $input, Labels $labels, \Closure $taken): Code
    {
        $entered = $input->string('code');
        if ($entered !== null) {
            $code = Code::of($entered);
            if ($taken($code->value)) {
                throw CatalogRuleViolation::because('yiggle_hive.catalog.error.code_taken', [
                    '{code}' => $code->value,
                ]);
            }

            return $code;
        }

        $base = Code::fromLabel($labels->first());
        $code = $base;
        for ($number = 2; $taken($code->value); ++$number) {
            $code = Code::of(substr($base->value, 0, Code::MAX_LENGTH - 4) . '_' . $number);
        }

        return $code;
    }
}
