<?php

declare(strict_types=1);

namespace Yiggle\Hive\Discount\UserInterface\Controller\Admin;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Discount\Application\Admin\DiscountListView;
use Yiggle\Hive\Discount\Domain\Model\DiscountCode;
use Yiggle\Hive\Discount\Domain\Model\DiscountCodeSeries;
use Yiggle\Hive\Discount\Domain\Model\DiscountStanding;
use Yiggle\Hive\Discount\Domain\Model\DiscountType;
use Yiggle\Hive\Discount\Domain\Repository\DiscountCodeRepositoryInterface;
use Yiggle\Hive\Discount\UserInterface\DiscountFields;

/**
 * The rows of the discount list: a single code or a series, each with what it gives, until when, how often it was
 * used and which forms it is for.
 *
 * @internal
 */
final readonly class DiscountListRows
{
    public const string KIND_CODE = 'code';

    public const string KIND_SERIES = 'series';

    public function __construct(
        private DiscountCodeRepositoryInterface $codes,
        private TranslatorInterface $translator,
        private DiscountFields $fields,
    ) {
    }

    /**
     * Every view chip with its count; all is the sum of where each discount stands.
     *
     * @param array<string, int> $standings by standing
     *
     * @return list<array{key: string, label: string, count: int}>
     */
    public function counts(array $standings, string $locale): array
    {
        return array_map(fn (DiscountListView $view): array => [
            'key' => $view->value,
            'label' => $this->trans($view->label(), $locale),
            'count' => $view === DiscountListView::All ? array_sum($standings) : $standings[$view->value] ?? 0,
        ], DiscountListView::cases());
    }

    /**
     * @param list<DiscountCode|DiscountCodeSeries> $items
     *
     * @return list<array<string, mixed>>
     */
    public function of(array $items, \DateTimeImmutable $now, string $locale): array
    {
        $seriesUuids = array_values(array_map(
            static fn (DiscountCodeSeries $series): string => $series->getUuid(),
            array_filter($items, static fn (DiscountCode|DiscountCodeSeries $item): bool => $item instanceof DiscountCodeSeries),
        ));
        $usage = $seriesUuids === [] ? [] : $this->codes->usageBySeries($seriesUuids);

        return array_map(
            fn (DiscountCode|DiscountCodeSeries $item): array => $item instanceof DiscountCode
                ? $this->codeRow($item, $now, $locale)
                : $this->seriesRow($item, $usage[$item->getUuid()] ?? null, $now, $locale),
            $items,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function codeRow(DiscountCode $code, \DateTimeImmutable $now, string $locale): array
    {
        return [
            'id' => $code->getUuid(),
            'kind' => self::KIND_CODE,
            'name' => $code->getCode(),
            'kindLabel' => $this->trans('yiggle_hive.commerce.discount_codes.kind_code', $locale),
            'discount' => $this->discount($code, $locale),
            'validUntil' => $code->getValidUntil()?->format(\DATE_ATOM),
            'uses' => $code->usage()->maxUses() === null
                ? (string) $code->usage()->uses()
                : $this->translator->trans('yiggle_hive.commerce.discount_codes.uses_of', [
                    '{used}' => $code->usage()->uses(),
                    '{max}' => $code->usage()->maxUses(),
                ], 'admin', $locale),
            'forms' => $this->forms($code->getForms(), $locale),
            'active' => $code->isActive(),
            'validFrom' => $code->getValidFrom()?->format(\DATE_ATOM),
            'standing' => DiscountStanding::of($code->isActive(), $code->getValidFrom(), $code->getValidUntil(), $code->usage()->hasUsesLeft(), $now)->value,
        ];
    }

    /**
     * @param array{total: int, used: int}|null $usage
     *
     * @return array<string, mixed>
     */
    private function seriesRow(DiscountCodeSeries $series, ?array $usage, \DateTimeImmutable $now, string $locale): array
    {
        $total = $usage['total'] ?? 0;
        $used = $usage['used'] ?? 0;

        return [
            'id' => $series->getUuid(),
            'kind' => self::KIND_SERIES,
            'name' => $series->getName(),
            'kindLabel' => $this->trans('yiggle_hive.commerce.discount_codes.kind_series', $locale),
            'discount' => $this->discount($series, $locale),
            'validUntil' => $series->getValidUntil()?->format(\DATE_ATOM),
            'uses' => $this->translator->trans('yiggle_hive.commerce.discount_series.usage_summary', [
                '{total}' => $total,
                '{used}' => $used,
                '{left}' => $total - $used,
            ], 'admin', $locale),
            'forms' => $this->forms($series->getForms(), $locale),
            'active' => $series->isActive(),
            'validFrom' => $series->getValidFrom()?->format(\DATE_ATOM),
            'standing' => DiscountStanding::of($series->isActive(), $series->getValidFrom(), $series->getValidUntil(), $used < $total, $now)->value,
        ];
    }

    /**
     * With the amount it counts from, as that decides what it is worth.
     */
    private function discount(DiscountCode|DiscountCodeSeries $item, string $locale): string
    {
        $label = $this->fields->label($item->getType(), $item->getValue(), $locale);
        $minimum = $item->getConditions()->minimumMinor;

        return $minimum === 0 ? $label : $this->translator->trans('yiggle_hive.commerce.discount_codes.discount_from', [
            '{discount}' => $label,
            '{minimum}' => $this->fields->label(DiscountType::Fixed, $minimum, $locale),
        ], 'admin', $locale);
    }

    /**
     * @param list<string> $forms
     */
    private function forms(array $forms, string $locale): string
    {
        return $forms === [] ? $this->trans('yiggle_hive.commerce.discount_codes.all_forms', $locale) : (string) \count($forms);
    }

    private function trans(string $key, string $locale): string
    {
        return $this->translator->trans($key, [], 'admin', $locale);
    }
}
