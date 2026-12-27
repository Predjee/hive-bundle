<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Model;

use Yiggle\Hive\Shared\Domain\Refusal\RefusedChangeInterface;

/**
 * A catalogue rule the change breaks. The message is an `admin` translation key.
 *
 * @api
 */
final class CatalogRuleViolation extends \DomainException implements RefusedChangeInterface
{
    /**
     * @var array<string, string|int>
     */
    public array $parameters = [];

    /**
     * The field the editor has to change, empty when the change as a whole breaks the rule.
     */
    public string $property = '';

    /**
     * @param array<string, string|int> $parameters placeholders of the message, such as `{code}`
     */
    public static function at(string $property, string $translationKey, array $parameters = []): self
    {
        $violation = self::because($translationKey, $parameters);
        $violation->property = $property;

        return $violation;
    }

    /**
     * Names the field when the rule did not know it.
     */
    public function on(string $property): self
    {
        if ($this->property === '') {
            $this->property = $property;
        }

        return $this;
    }

    /**
     * @param array<string, string|int> $parameters placeholders of the message, such as `{code}`
     */
    public static function because(string $translationKey, array $parameters = []): self
    {
        $violation = new self($translationKey);
        $violation->parameters = $parameters;

        return $violation;
    }

    #[\Override]
    public function property(): string
    {
        return $this->property;
    }

    #[\Override]
    public function parameters(): array
    {
        return $this->parameters;
    }
}
