<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Domain\Definition;

use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\FieldConfig;
use Yiggle\Hive\Form\Domain\Model\StepField;

/**
 * @api
 */
final readonly class FieldDefinition
{
    public string $name;

    public string $label;

    public string $type;

    /**
     * @var array<string, mixed>
     */
    public array $config;

    public bool $required;

    public int $width;

    public bool $includeInAdminMail;

    public bool $includeInCustomerMail;

    /**
     * @param array<string, mixed>|null $conditions
     */
    public function __construct(
        public string $uuid,
        FieldQuestion $question,
        FieldPlacement $placement = new FieldPlacement(),
        public ?string $basePrice = null,
        public ?array $conditions = null,
    ) {
        $this->name = $question->name;
        $this->label = $question->label;
        $this->type = $question->type;
        $this->config = $question->config;
        $this->required = $placement->required;
        $this->width = $placement->width;
        $this->includeInAdminMail = $placement->includeInAdminMail;
        $this->includeInCustomerMail = $placement->includeInCustomerMail;
    }

    /**
     * The same question under another label.
     *
     * @internal
     */
    public function labelled(string $label): self
    {
        return new self(
            $this->uuid,
            new FieldQuestion($this->name, $label, $this->type, $this->config),
            new FieldPlacement($this->required, $this->width, $this->includeInAdminMail, $this->includeInCustomerMail),
            $this->basePrice,
            $this->conditions,
        );
    }

    /**
     * @internal
     */
    public static function of(StepField $stepField): self
    {
        $field = $stepField->getField();

        return new self(
            $stepField->getUuid(),
            new FieldQuestion($field->getName(), $field->getLabel(), $field->getType(), self::question($field)),
            new FieldPlacement($stepField->isRequired(), $stepField->getWidth(), $stepField->isIncludeInAdminMail(), $stepField->isIncludeInCustomerMail()),
            $stepField->getBasePrice(),
            $stepField->getConditions()?->toArray(),
        );
    }

    /**
     * Of an option source only what an answer needs to be read later: prices and stock change all day, and each change
     * would make another definition.
     *
     * @return array<string, mixed>
     */
    private static function question(Field $field): array
    {
        $config = $field->getConfig();
        if ($field->getOptionSources() === []) {
            return $config;
        }
        $config = self::readable($config);
        if (\is_array($config['rowFields'] ?? null)) {
            $config['rowFields'] = array_map(static fn (mixed $row): mixed => \is_array($row) ? self::readable($row) : $row, $config['rowFields']);
        }

        return $config;
    }

    /**
     * @param array<string, mixed> $settings
     *
     * @return array<string, mixed>
     */
    private static function readable(array $settings): array
    {
        if (\is_string($settings['optionSource'] ?? null) && $settings['optionSource'] !== '') {
            $settings['options'] = array_map(static fn (array $option): array => [
                'value' => $option['value'],
                'label' => $option['label'],
            ], FieldConfig::of($settings)->options());
        }

        return $settings;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'uuid' => $this->uuid,
            'name' => $this->name,
            'label' => $this->label,
            'type' => $this->type,
            'config' => $this->config,
            'required' => $this->required,
            'width' => $this->width,
            'includeInAdminMail' => $this->includeInAdminMail,
            'includeInCustomerMail' => $this->includeInCustomerMail,
            'basePrice' => $this->basePrice,
            'conditions' => $this->conditions,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $config = $data['config'] ?? [];
        $conditions = $data['conditions'] ?? null;

        return new self(
            (string) ($data['uuid'] ?? ''),
            new FieldQuestion((string) ($data['name'] ?? ''), (string) ($data['label'] ?? ''), (string) ($data['type'] ?? ''), \is_array($config) ? self::stringKeys($config) : []),
            new FieldPlacement((bool) ($data['required'] ?? false), (int) ($data['width'] ?? 100), (bool) ($data['includeInAdminMail'] ?? true), (bool) ($data['includeInCustomerMail'] ?? true)),
            isset($data['basePrice']) && \is_string($data['basePrice']) ? $data['basePrice'] : null,
            \is_array($conditions) ? self::stringKeys($conditions) : null,
        );
    }

    /**
     * @param array<mixed> $values
     * @return array<string, mixed>
     */
    private static function stringKeys(array $values): array
    {
        $result = [];
        foreach ($values as $key => $value) {
            $result[(string) $key] = $value;
        }

        return $result;
    }
}
