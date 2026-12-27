<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Admin\Promotion;

use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Model\Labels;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Shop\Application\Admin\Agreement\CoveringFields;
use Yiggle\Hive\Shop\Domain\Model\Promotion;

/**
 * @internal
 */
final readonly class PromotionMapper
{
    private const string ERROR = 'yiggle_hive.shop.promotion.error.';

    public function __construct(
        private SiteClock $clock,
    ) {
    }

    /**
     * @throws CatalogRuleViolation
     */
    public function create(PromotionInput $input, string $locale): Promotion
    {
        $promotion = new Promotion(self::named(Labels::of([]), $locale, $input->name));
        $this->apply($promotion, $input, $locale);
        // What has begun already is shown at once.
        $promotion->shown($this->clock->now());

        return $promotion;
    }

    /**
     * @throws CatalogRuleViolation
     */
    public function apply(Promotion $promotion, PromotionInput $input, string $locale): void
    {
        $promotion->rename(self::named($promotion->getNames(), $locale, $input->name));
        CoveringFields::apply($promotion, $input);
        $every = self::number('every', $input->every, 2, 100) ?? $promotion->getEvery();
        $promotion->give($every, self::number('percent', $input->percent, 1, 100) ?? $promotion->getPercent());
        $from = $input->startsAt === null ? $promotion->getStartsAt() : $this->moment('startsAt', $input->startsAt);
        $until = $input->endsAt === null ? $promotion->getEndsAt() : $this->moment('endsAt', $input->endsAt);
        if ($from !== null && $until !== null && $until <= $from) {
            throw CatalogRuleViolation::at('endsAt', self::ERROR . 'until_before_from');
        }
        $promotion->last($from, $until);
        $promotion->activate($input->active ?? $promotion->isActive());
    }

    /**
     * @throws CatalogRuleViolation
     */
    private static function named(Labels $names, string $locale, ?string $entered): Labels
    {
        try {
            return Labels::required($names->withText($locale, $entered)->all());
        } catch (CatalogRuleViolation $violation) {
            throw $violation->on('name');
        }
    }

    /**
     * @throws CatalogRuleViolation
     */
    private static function number(string $field, int|string|float|null $entered, int $least, int $most): ?int
    {
        if ($entered === null || $entered === '') {
            return null;
        }
        $number = filter_var($entered, \FILTER_VALIDATE_INT);

        return $number !== false && $number >= $least && $number <= $most ? $number : throw CatalogRuleViolation::at($field, self::ERROR . 'number', [
            '{least}' => (string) $least,
            '{most}' => (string) $most,
        ]);
    }

    /**
     * @throws CatalogRuleViolation
     */
    private function moment(string $field, string $entered): ?\DateTimeImmutable
    {
        try {
            return $this->clock->read($entered);
        } catch (\InvalidArgumentException) {
            throw CatalogRuleViolation::at($field, self::ERROR . 'no_moment');
        }
    }
}
