<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Export;

use Yiggle\Hive\Shared\Domain\Money\Currency;

/**
 * So writers can store it as a number instead of text.
 *
 * @internal
 */
final readonly class ExportAmount
{
    public function __construct(
        public int $minor,
        public Currency $currency,
    ) {
    }

    /**
     * Without separators between thousands, which not every spreadsheet reads as a number.
     */
    public function format(string $decimalPoint): string
    {
        return str_replace('.', $decimalPoint, $this->decimal());
    }

    /**
     * For a cell that only takes text, in the language of the export.
     */
    public function text(): string
    {
        return $this->format(CsvNotation::of(\Locale::getDefault())->decimalPoint);
    }

    public function decimal(): string
    {
        return $this->currency->toDecimal($this->minor);
    }
}
