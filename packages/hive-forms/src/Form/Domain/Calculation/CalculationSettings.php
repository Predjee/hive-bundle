<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Domain\Calculation;

use Yiggle\Hive\Form\Domain\Model\FieldConfig;

/**
 * What an editor set on a calculation.
 *
 * @api
 */
final readonly class CalculationSettings
{
    private const int MOST_DECIMALS = 4;

    private const int DECIMALS = 2;

    private function __construct(
        /**
         * @internal
         */
        public ?Formula $formula,
        public int $decimals,
        public string $unit,
    ) {
    }

    /**
     * @param array<string, mixed> $config
     */
    public static function of(array $config): self
    {
        $settings = FieldConfig::of($config);

        return new self(
            Formula::of($settings->string('formula')),
            max(0, min(self::MOST_DECIMALS, $settings->nullableInt('decimals') ?? self::DECIMALS)),
            trim($settings->string('unit')),
        );
    }

    /**
     * @param array<string, mixed> $answers as in `AnswerNumbers`
     */
    public function result(array $answers): ?float
    {
        $result = $this->formula?->result(new AnswerNumbers($answers)->of(...));

        return $result === null ? null : Arithmetic::round($result, $this->decimals);
    }

    /**
     * Such as "12,5 m²".
     */
    public function text(float $result, string $locale): string
    {
        $formatter = new \NumberFormatter($locale, \NumberFormatter::DECIMAL);
        $formatter->setAttribute(\NumberFormatter::MAX_FRACTION_DIGITS, $this->decimals);

        return trim($formatter->format($result) . ' ' . $this->unit);
    }
}
