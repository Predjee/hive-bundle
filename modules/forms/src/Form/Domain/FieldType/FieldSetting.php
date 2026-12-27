<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Domain\FieldType;

/**
 * One setting of a field type in the form builder, as `AdminFieldTypeInterface::getSuluProperties()` returns it:
 * `FieldSetting::number('maxRows', 'app.max_rows')->min('0')->step('1')->colspan(6)`. `FieldSetting::list()` turns
 * the settings into that array.
 *
 * @api
 */
final readonly class FieldSetting
{
    private const string MONEY_STEP = '0.01';

    /**
     * @param array<string, mixed> $config
     */
    private function __construct(
        private array $config,
    ) {
    }

    /**
     * A setting of any Sulu field type, such as `text_editor` or `single_media_selection`. Without a title, the form
     * builder labels it `yiggle_hive.form.field.<name>`.
     */
    public static function of(string $type, string $name, ?string $title = null): self
    {
        $setting = new self([
            'name' => $name,
            'type' => $type,
        ]);

        return $title === null ? $setting : $setting->meta('title', $title);
    }

    public static function textLine(string $name, ?string $title = null): self
    {
        return self::of('text_line', $name, $title);
    }

    public static function number(string $name, string $title): self
    {
        return self::of('number', $name, $title);
    }

    /**
     * Whether visitors see the price at the question, on for a new one. Named `showPrice`.
     */
    public static function shownPrice(): self
    {
        return self::toggle('showPrice', 'yiggle_hive.form.field.show_price')->partOf(CoreFieldType::PRICE_PART)->param('default_value', true)->colspan(4);
    }

    /**
     * A decimal amount shown with the form's currency, never below zero.
     */
    public static function money(string $name, string $title): self
    {
        return self::of(AdminFieldTypeInterface::MONEY_TYPE, $name, $title)->min('0')->step(self::MONEY_STEP);
    }

    /**
     * Shown as a switch.
     */
    public static function toggle(string $name, string $title): self
    {
        return self::of('checkbox', $name, $title)->meta('type', 'toggler');
    }

    public static function checkbox(string $name, string $title): self
    {
        return self::of('checkbox', $name, $title);
    }

    /**
     * @param array<string, string> $choices titles by value
     */
    public static function singleSelect(string $name, string $title, array $choices): self
    {
        return self::of('single_select', $name, $title)->choices($choices);
    }

    /**
     * @param array<string, string> $choices titles by value
     */
    public static function multiSelect(string $name, string $title, array $choices): self
    {
        return self::of('select', $name, $title)->choices($choices);
    }

    /**
     * Rows of one or more kinds, each with its own settings.
     *
     * @param array<string, array{title: string, settings: array<int, self|array<string, mixed>>}> $kinds by kind key
     */
    public static function block(string $name, string $title, array $kinds): self
    {
        $types = [];
        foreach ($kinds as $key => $kind) {
            $types[$key] = [
                'meta' => [
                    'title' => $kind['title'],
                ],
                'properties' => self::list(...$kind['settings']),
            ];
        }

        return self::of('block', $name, $title)->with('types', $types);
    }

    /**
     * Also takes settings that are arrays already, such as those of another field type.
     *
     * @param self|array<string, mixed> ...$settings
     *
     * @return list<array<string, mixed>>
     */
    public static function list(self|array ...$settings): array
    {
        return array_values(array_map(static fn (self|array $setting): array => $setting instanceof self ? $setting->toArray() : $setting, $settings));
    }

    /**
     * Out of 12 columns.
     */
    public function colspan(int $columns): self
    {
        return $this->with('colspan', $columns);
    }

    public function mandatory(bool $mandatory = true): self
    {
        return $this->with('mandatory', $mandatory);
    }

    /**
     * Left out of the form builder where the part with this tag is not registered (see `FieldTypePart`).
     */
    public function partOf(string $part): self
    {
        return $this->with(AdminFieldTypeInterface::PART, $part);
    }

    /**
     * A translation key of the explanation next to the setting.
     */
    public function infoText(string $key): self
    {
        return $this->meta('info_text', $key);
    }

    public function min(string $value): self
    {
        return $this->param('min', $value);
    }

    public function max(string $value): self
    {
        return $this->param('max', $value);
    }

    public function step(string $value): self
    {
        return $this->param('step', $value);
    }

    public function param(string $name, string|bool $value): self
    {
        $params = \is_array($this->config['params'] ?? null) ? $this->config['params'] : [];
        $params[] = [
            'name' => $name,
            'value' => $value,
        ];

        return $this->with('params', $params);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->config;
    }

    /**
     * @param array<string, string> $choices
     */
    private function choices(array $choices): self
    {
        $values = [];
        foreach ($choices as $value => $title) {
            $values[] = [
                'name' => (string) $value,
                'title' => $title,
            ];
        }

        return $this->with('params', [[
            'name' => 'values',
            'type' => 'collection',
            'value' => $values,
        ]]);
    }

    private function meta(string $key, string $value): self
    {
        $meta = \is_array($this->config['meta'] ?? null) ? $this->config['meta'] : [];
        $meta[$key] = $value;

        return $this->with('meta', $meta);
    }

    private function with(string $key, mixed $value): self
    {
        return new self([
            ...$this->config,
            $key => $value,
        ]);
    }
}
