<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Sulu\Metadata;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Application\Pricing\TaxRateLabels;
use Yiggle\Hive\Form\Application\Pricing\TaxRatePercentagesInterface;

/**
 * The VAT rates of the seller's country as choices; nothing chosen is the product's rate, else the standard one.
 *
 * @internal
 */
final readonly class TaxChoicesProvider
{
    public function __construct(
        private TranslatorInterface $translator,
        private TaxRatePercentagesInterface $rates,
        private RequestStack $requests,
        #[Autowire(param: 'kernel.default_locale')]
        private string $defaultLocale,
    ) {
    }

    /**
     * @return list<array{name: string, title: string}>
     */
    public function getValues(): array
    {
        $locale = $this->requests->getMainRequest()?->getLocale() ?? $this->defaultLocale;
        $labels = [
            '' => $this->translator->trans('yiggle_hive.shop.terms.tax_default', [], 'admin', $locale),
        ] + new TaxRateLabels($this->translator, $this->rates)->of($locale);

        return array_map(static fn (string $value, string $title): array => [
            'name' => $value,
            'title' => $title,
        ], array_map(strval(...), array_keys($labels)), array_values($labels));
    }
}
