<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\Input;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * How a property behaves: per language or not, unique among products, offered as a filter, and its choices. Its
 * kind's settings arrive as fields of their own and are added with `withSettings()`. Null keeps what it has.
 *
 * @internal
 */
final readonly class AttributeBehaviourInput
{
    /**
     * @param list<ChoiceInput>|null    $choices
     * @param array<string, mixed>|null $settings
     */
    public function __construct(
        public ?bool $translatable = null,
        public ?bool $uniqueValues = null,
        public ?bool $filterable = null,
        public ?string $externalId = null,
        #[Assert\Valid]
        public ?array $choices = null,
        public ?array $settings = null,
    ) {
    }

    /**
     * @param array<string, mixed> $settings
     */
    public function withSettings(array $settings): self
    {
        return new self($this->translatable, $this->uniqueValues, $this->filterable, $this->externalId, $this->choices, $settings);
    }
}
