<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Admin\Settings;

/**
 * Labels and help are translation keys (domain `admin`).
 *
 * @api
 */
final class SettingsField
{
    private const int FULL_WIDTH = 12;

    private int $colspan = self::FULL_WIDTH;

    private bool $required = false;

    private ?string $help = null;

    private ?string $visibleCondition = null;

    private ?string $disabledCondition = null;

    private ?string $defaultType = null;

    /**
     * @var array<string, SettingsFieldOption>
     */
    private array $options = [];

    /**
     * @var list<SettingsBlockType>
     */
    private array $blockTypes = [];

    public function __construct(
        private readonly string $name,
        private readonly string $type,
        private readonly ?string $label = null,
    ) {
    }

    public function colspan(int $colspan): self
    {
        if ($colspan < 1 || $colspan > self::FULL_WIDTH) {
            throw new \InvalidArgumentException(\sprintf('The colspan of "%s" must be between 1 and 12.', $this->name));
        }

        $this->colspan = $colspan;

        return $this;
    }

    public function required(): self
    {
        $this->required = true;

        return $this;
    }

    public function help(string $help): self
    {
        $this->help = $help;

        return $this;
    }

    public function visibleWhen(string $switch, string ...$switches): self
    {
        return $this->visibleIf(implode(' || ', array_map(
            static fn (string $name): string => $name . ' == true',
            [$switch, ...$switches],
        )));
    }

    /**
     * A jexl condition over the other fields' values, e.g. `paymentMode != "none"`.
     */
    public function visibleIf(string $condition): self
    {
        $this->visibleCondition = $condition;

        return $this;
    }

    /**
     * E.g. `invoicesBlocked == true`.
     */
    public function disabledIf(string $condition): self
    {
        $this->disabledCondition = $condition;

        return $this;
    }

    /**
     * Still sent with the form, such as an id.
     */
    public function hidden(): self
    {
        $this->visibleCondition = 'false';

        return $this;
    }

    public function readOnly(): self
    {
        $this->disabledCondition = 'true';

        return $this;
    }

    public function param(string $name, string|int|bool $value): self
    {
        return $this->option(SettingsFieldOption::value($name, $value));
    }

    /**
     * A text parameter in the editor's language, e.g. `add_button_text` of a blocks field.
     */
    public function translatedParam(string $name, string $translationKey): self
    {
        return $this->option(SettingsFieldOption::translated($name, $translationKey));
    }

    /**
     * E.g. `schemes` of a url field.
     *
     * @param array<string|int, string|null> $entries entry name => value
     */
    public function paramList(string $name, array $entries): self
    {
        return $this->option(SettingsFieldCollections::params($name, $entries));
    }

    /**
     * @param array<string|int, string> $choices stored value => label translation key
     */
    public function choices(array $choices): self
    {
        return $this->option(SettingsFieldCollections::choices($choices));
    }

    /**
     * The `cards` option lists each card's explanation (title) and icon (value).
     *
     * @param array<string|int, SettingsChoiceCard> $cards stored value => card
     */
    public function cards(array $cards): self
    {
        return $this->param('display', 'cards')
            ->choices(array_map(static fn (SettingsChoiceCard $card): string => $card->label, $cards))
            ->option(SettingsFieldCollections::cards($cards));
    }

    /**
     * From a public service with a `getValues(): list<array{name: string, title: string}>` method, read while the admin
     * loads the tab.
     */
    public function choicesFrom(string $serviceId): self
    {
        return $this->option(SettingsFieldOption::expression(
            'values',
            \sprintf("service('%s').getValues()", str_replace('\\', '\\\\', $serviceId)),
        ));
    }

    public function defaultValue(string|int $value): self
    {
        if (\in_array($this->type, ['text_line', 'text_area', 'text_editor', 'email', 'date', 'datetime'], true)) {
            throw new \LogicException(\sprintf('The field "%s" of type "%s" cannot start with a value.', $this->name, $this->type));
        }
        return $this->param('default_value', $value);
    }

    /**
     * The first one added is the default type.
     *
     * @param \Closure(SettingsBlockType): void $fields
     */
    public function blockType(string $name, ?string $title, \Closure $fields): self
    {
        $type = new SettingsBlockType($name, $title);
        $fields($type);
        $this->blockTypes[] = $type;
        $this->defaultType ??= $name;

        return $this;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function type(): string
    {
        // Sulu's own number field starts empty, whatever its default.
        return $this->type === 'number' && isset($this->options['default_value']) ? 'hive_number' : $this->type;
    }

    public function label(): ?string
    {
        return $this->label;
    }

    public function helpText(): ?string
    {
        return $this->help;
    }

    public function width(): int
    {
        return $this->colspan;
    }

    public function isRequired(): bool
    {
        return $this->required;
    }

    public function visibleCondition(): ?string
    {
        return $this->visibleCondition;
    }

    public function disabledCondition(): ?string
    {
        return $this->disabledCondition;
    }

    public function defaultType(): ?string
    {
        return $this->defaultType;
    }

    /**
     * @return list<SettingsFieldOption>
     */
    public function options(): array
    {
        return array_values($this->options);
    }

    /**
     * @return list<SettingsBlockType>
     */
    public function blockTypes(): array
    {
        return $this->blockTypes;
    }

    private function option(SettingsFieldOption $option): self
    {
        $this->options[$option->name] = $option;

        return $this;
    }
}
