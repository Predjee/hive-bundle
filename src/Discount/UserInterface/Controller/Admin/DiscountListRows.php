<?php

declare(strict_types=1);

namespace Yiggle\Hive\Discount\UserInterface\Controller\Admin;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Discount\Domain\Model\DiscountCode;
use Yiggle\Hive\Discount\Domain\Model\DiscountCodeSeries;
use Yiggle\Hive\Discount\Domain\Repository\DiscountCodeRepositoryInterface;
use Yiggle\Hive\Discount\UserInterface\DiscountCodeUsage;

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
    ) {
    }

    /**
     * @param list<DiscountCode|DiscountCodeSeries> $items
     *
     * @return list<array<string, mixed>>
     */
    public function of(array $items, string $locale): array
    {
        $seriesUuids = array_values(array_map(
            static fn (DiscountCodeSeries $series): string => $series->getUuid(),
            array_filter($items, static fn (DiscountCode|DiscountCodeSeries $item): bool => $item instanceof DiscountCodeSeries),
        ));
        $usage = $seriesUuids === [] ? [] : $this->codes->usageBySeries($seriesUuids);

        return array_map(
            fn (DiscountCode|DiscountCodeSeries $item): array => $item instanceof DiscountCode
                ? $this->codeRow($item, $locale)
                : $this->seriesRow($item, $usage[$item->getUuid()] ?? null, $locale),
            $items,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function codeRow(DiscountCode $code, string $locale): array
    {
        return [
            'id' => $code->getUuid(),
            'kind' => self::KIND_CODE,
            'name' => $code->getCode(),
            'kindLabel' => $this->trans('yiggle_hive.commerce.discount_codes.kind_code', $locale),
            'discount' => DiscountCodeUsage::discountLabel($code->getType(), $code->getValue()),
            'validUntil' => $code->getValidUntil()?->format(\DATE_ATOM),
            'uses' => $code->usage()->maxUses() === null
                ? (string) $code->usage()->uses()
                : $this->translator->trans('yiggle_hive.commerce.discount_codes.uses_of', [
                    '{used}' => $code->usage()->uses(),
                    '{max}' => $code->usage()->maxUses(),
                ], 'admin', $locale),
            'forms' => $this->forms($code->getForms(), $locale),
            'active' => $code->isActive(),
        ];
    }

    /**
     * @param array{total: int, used: int}|null $usage
     *
     * @return array<string, mixed>
     */
    private function seriesRow(DiscountCodeSeries $series, ?array $usage, string $locale): array
    {
        $total = $usage['total'] ?? 0;
        $used = $usage['used'] ?? 0;

        return [
            'id' => $series->getUuid(),
            'kind' => self::KIND_SERIES,
            'name' => $series->getName(),
            'kindLabel' => $this->trans('yiggle_hive.commerce.discount_codes.kind_series', $locale),
            'discount' => DiscountCodeUsage::discountLabel($series->getType(), $series->getValue()),
            'validUntil' => $series->getValidUntil()?->format(\DATE_ATOM),
            'uses' => $this->translator->trans('yiggle_hive.commerce.discount_series.usage_summary', [
                '{total}' => $total,
                '{used}' => $used,
                '{left}' => $total - $used,
            ], 'admin', $locale),
            'forms' => $this->forms($series->getForms(), $locale),
            'active' => $series->isActive(),
        ];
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
