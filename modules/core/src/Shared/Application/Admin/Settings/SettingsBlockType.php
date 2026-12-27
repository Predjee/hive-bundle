<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Admin\Settings;

/**
 * @api
 */
final class SettingsBlockType extends SettingsFields
{
    /**
     * @var list<string>
     */
    private array $preview = [];

    public function __construct(
        private readonly string $name,
        private readonly ?string $title = null,
    ) {
    }

    /**
     * The fields a closed block shows; without it Sulu chooses.
     */
    public function preview(string ...$fields): self
    {
        $this->preview = array_values($fields);

        return $this;
    }

    public function shows(SettingsField $field): bool
    {
        return \in_array($field->name(), $this->preview, true);
    }

    public function name(): string
    {
        return $this->name;
    }

    public function title(): ?string
    {
        return $this->title;
    }
}
