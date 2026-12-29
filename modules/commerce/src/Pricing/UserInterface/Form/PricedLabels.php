<?php

declare(strict_types=1);

namespace Yiggle\Hive\Pricing\UserInterface\Form;

use Symfony\Component\Form\ChoiceList\View\ChoiceView;
use Symfony\Component\Form\FormView;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Form\Domain\Model\FieldConfig;
use Yiggle\Hive\Shared\Application\Money\MoneyFormatter;
use Yiggle\Hive\Shared\Domain\Money\Currency;

/**
 * Puts the price behind the label of a question, or of each of its choices. Only what is shown changes: the answer, the summary and the
 * mails keep the label as it was typed.
 *
 * @internal
 */
final readonly class PricedLabels
{
    /**
     * The setting of a question. Without it nothing is added, so a price somebody typed in a label is not shown twice.
     */
    public const string SETTING = 'showPrice';

    public function __construct(
        private TranslatorInterface $translator,
        private MoneyFormatter $money = new MoneyFormatter(),
    ) {
    }

    /**
     * @param array<string, mixed> $config with its `type`
     */
    public function add(FormView $question, array $config, Currency $currency, string $locale): void
    {
        if (\is_array($question->vars['offers'] ?? null)) {
            // Shown as what is for sale, it says what it costs.
            $question->vars['offers'] = array_map(fn (array $offer): array => $this->priced($offer, $currency, $locale), $question->vars['offers']);

            return;
        }
        $rowFields = $config['rowFields'] ?? null;
        if (\is_array($rowFields)) {
            $this->addInRows($question, $rowFields, $currency, $locale);

            return;
        }
        if (! FieldConfig::of($config)->bool(self::SETTING)) {
            return;
        }
        match ($config['type'] ?? null) {
            CoreFieldType::CHOICE_WITH_PRICE => $this->toChoices($question, $config, $currency, $locale),
            CoreFieldType::QUANTITY_WITH_PRICE => $this->toQuestion($question, $config, 'yiggle_hive.form.price_each', $currency, $locale),
            default => $this->toQuestion($question, $config, 'yiggle_hive.form.price_at', $currency, $locale),
        };
    }

    /**
     * @param array<string, mixed> $offer
     *
     * @return array<string, mixed>
     */
    private function priced(array $offer, Currency $currency, string $locale): array
    {
        $text = fn (mixed $minor): ?string => \is_int($minor) && $minor > 0 ? $this->money->format($minor, $currency->code, $locale) : null;

        return [
            ...$offer,
            'price' => $offer['price'] ?? $text($offer['priceMinor'] ?? $currency->toMinor($offer['priceEntered'] ?? 0)),
            // In a calendar there is no room for the cents that are not there.
            'from' => preg_replace('/[.,]00(?!\d)/', '', (string) $text($offer['fromMinor'])) ?: null,
        ];
    }

    /**
     * @param array<array-key, mixed> $rowFields
     */
    private function addInRows(FormView $group, array $rowFields, Currency $currency, string $locale): void
    {
        foreach (array_filter($rowFields, is_array(...)) as $config) {
            $name = $config['name'] ?? null;
            foreach (\is_string($name) ? self::inEveryRow($group, $name) : [] as $question) {
                $this->add($question, $config, $currency, $locale);
            }
        }
    }

    /**
     * Also in the empty row the browser copies for a next one.
     *
     * @return list<FormView>
     */
    private static function inEveryRow(FormView $group, string $name): array
    {
        $rows = array_filter([...array_values($group->children), $group->vars['prototype'] ?? null], static fn (mixed $row): bool => $row instanceof FormView);

        return array_values(array_filter(array_map(static fn (FormView $row): ?FormView => $row->children[$name] ?? null, $rows)));
    }

    /**
     * @param array<string, mixed> $config
     */
    private function toChoices(FormView $question, array $config, Currency $currency, string $locale): void
    {
        $prices = self::prices($config, $currency);
        $priced = fn (mixed $label, mixed $value): mixed => \is_string($label) && \is_string($value) ? $this->label($label, $prices[$value] ?? 0, 'yiggle_hive.form.price_at', $currency, $locale) : $label;
        $choices = \is_array($question->vars['choices'] ?? null) ? $question->vars['choices'] : [];
        foreach (array_filter($choices, static fn (mixed $choice): bool => $choice instanceof ChoiceView) as $choice) {
            $choice->label = $priced($choice->label, $choice->value);
        }
        foreach ($question->children as $choice) {
            $choice->vars['label'] = $priced($choice->vars['label'], $choice->vars['value']);
        }
    }

    /**
     * Without an option from elsewhere, such as a product, which says its price itself.
     *
     * @param array<string, mixed> $config
     *
     * @return array<array-key, int> by the value of the option
     */
    private static function prices(array $config, Currency $currency): array
    {
        $own = array_filter(FieldConfig::of($config)->options(), static fn (array $option): bool => $option['hint'] === null);

        return array_combine(array_column($own, 'value'), array_map(static fn (array $option): int => $option['priceMinor'] ?? $currency->toMinor($option['price'] ?? 0), $own));
    }

    /**
     * @param array<string, mixed> $config
     */
    private function toQuestion(FormView $question, array $config, string $key, Currency $currency, string $locale): void
    {
        $question->vars['label'] = $this->label((string) $question->vars['label'], $currency->toMinor($config['price'] ?? 0), $key, $currency, $locale);
    }

    private function label(string $label, int $minor, string $key, Currency $currency, string $locale): string
    {
        return $minor <= 0 ? $label : $this->translator->trans($key, [
            '%label%' => $label,
            '%price%' => $this->money->format($minor, $currency->code, $locale),
        ], 'yiggle_hive', $locale);
    }
}
