<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Domain\Model;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * @internal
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
     * What its option source sets, read on first use and never stored.
     *
     * @var (\Closure(): array<string, mixed>)|array<string, mixed>|null
     */
    private \Closure|array|null $sourced = null;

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

    public function changeType(string $type): static
    {
        $this->type = $type;

        return $this;
    }

    /**
     * A field with an option source gets that source's options.
     *
     * @return array<string, mixed>
     */
    public function getConfig(): array
    {
        if ($this->getOptionSource() === null) {
            return $this->config;
        }
        if ($this->sourced instanceof \Closure) {
            $this->sourced = ($this->sourced)();
        }

        return [
            ...$this->config,
            'options' => [],
            ...$this->sourced ?? [],
        ];
    }

    /**
     * Options from a source are never stored, so the source stays the only place they change.
     *
     * @param array<string, mixed> $config
     */
    public function configure(array $config): static
    {
        $this->sourced = null;
        $this->config = $config;
        if ($this->getOptionSource() !== null) {
            unset($this->config['options']);
        }

        return $this;
    }

    /**
     * Only stored on a type that offers option sources.
     */
    public function getOptionSource(): ?string
    {
        $source = $this->config['optionSource'] ?? null;

        return \is_string($source) && $source !== '' ? $source : null;
    }

    /**
     * @param \Closure(): array<string, mixed> $config its `options`, and other settings the source decides
     */
    public function useSourcedOptions(\Closure $config): void
    {
        $this->sourced = $config;
    }
}
