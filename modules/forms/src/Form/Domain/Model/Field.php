<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Domain\Model;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * @api
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_fields')]
final class Field
{
    #[ORM\Id]
    #[ORM\Column(name: 'uuid', type: 'string', length: 36)]
    private string $uuid;

    #[ORM\Column(name: 'name', type: 'string', length: 255)]
    private string $name = '';

    #[ORM\Column(name: 'label', type: 'string', length: 255)]
    private string $label = '';

    #[ORM\Column(name: 'type', type: 'string', length: 64)]
    private string $type = 'text_line';

    /**
     * @var array<string, mixed>
     */
    #[ORM\Column(name: 'config', type: 'json')]
    private array $config = [];

    /**
     * What its option source sets, read when asked for and never stored.
     *
     * @var (\Closure(string): array<string, mixed>)|null
     */
    private ?\Closure $sourced = null;

    /**
     * @internal
     */
    public function __construct(?string $uuid = null)
    {
        $this->uuid = $uuid ?: Uuid::v7()->toRfc4122();
    }

    public function getUuid(): string
    {
        return $this->uuid;
    }

    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @internal
     */
    public function rename(string $name): static
    {
        $name = trim($name);
        if ($name === '') {
            throw new \InvalidArgumentException('Field name cannot be empty.');
        }

        $this->name = $name;

        return $this;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    /**
     * @internal
     */
    public function relabel(?string $label): static
    {
        $label = $label === null ? null : trim($label);

        if ($label === '') {
            throw new \InvalidArgumentException('Field label cannot be empty.');
        }

        $this->label = $label ?? '';

        return $this;
    }

    public function getType(): string
    {
        return $this->type;
    }

    /**
     * @internal
     */
    public function changeType(string $type): static
    {
        $this->type = $type;

        return $this;
    }

    /**
     * A question with an option source gets that source's options, also one in the rows of a group.
     *
     * @return array<string, mixed>
     */
    public function getConfig(): array
    {
        if ($this->getOptionSources() === []) {
            return $this->config;
        }

        return $this->eachSettings(fn (array $settings): array => self::sourceOf($settings) === null ? $settings : [
            ...$settings,
            'options' => [],
            ...$this->sourced === null ? [] : ($this->sourced)((string) self::sourceOf($settings)),
        ]);
    }

    /**
     * One of its own settings, without asking an option source.
     */
    public function getSetting(string $key): mixed
    {
        return $this->config[$key] ?? null;
    }

    /**
     * Options from a source are never stored, so the source stays the only place they change.
     *
     * @internal
     * @param array<string, mixed> $config
     */
    public function configure(array $config): static
    {
        $this->sourced = null;
        $this->config = $config;
        $this->config = $this->eachSettings(static fn (array $settings): array => self::sourceOf($settings) === null ? $settings : array_diff_key($settings, [
            'options' => true,
        ]));

        return $this;
    }

    /**
     * Only stored on a type that offers option sources.
     */
    public function getOptionSource(): ?string
    {
        return self::sourceOf($this->config);
    }

    /**
     * Its own, and those of the questions in its rows.
     *
     * @return list<string>
     */
    public function getOptionSources(): array
    {
        return array_values(array_unique(array_filter([
            self::sourceOf($this->config),
            ...array_map(self::sourceOf(...), FieldConfig::of($this->config)->rowFields()),
        ], static fn (?string $source): bool => $source !== null)));
    }

    /**
     * @internal
     * @param \Closure(string): array<string, mixed> $config for a source: its `options`, and other settings it decides
     */
    public function useSourcedOptions(\Closure $config): void
    {
        $this->sourced = $config;
    }

    /**
     * Its own settings and those of each row field.
     *
     * @param \Closure(array<string, mixed>): array<string, mixed> $change
     *
     * @return array<string, mixed>
     */
    private function eachSettings(\Closure $change): array
    {
        $config = $change($this->config);
        if (\is_array($config['rowFields'] ?? null)) {
            // As they were, so what an editor left half finished stays where it is.
            $config['rowFields'] = array_map(static fn (mixed $row): mixed => \is_array($row) ? $change($row) : $row, $config['rowFields']);
        }

        return $config;
    }

    /**
     * @param array<mixed> $settings
     */
    private static function sourceOf(array $settings): ?string
    {
        $source = $settings['optionSource'] ?? null;

        return \is_string($source) && $source !== '' ? $source : null;
    }
}
