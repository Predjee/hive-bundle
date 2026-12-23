<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Model;

/**
 * A catalogue rule the change breaks. The message is an `admin` translation key.
 *
 * @internal
 */
final class CatalogRuleViolation extends \DomainException
{
    /**
     * @var array<string, string|int>
     */
    public array $parameters = [];

    /**
     * @param array<string, string|int> $parameters placeholders of the message, such as `{code}`
     */
    public static function because(string $translationKey, array $parameters = []): self
    {
        $violation = new self($translationKey);
        $violation->parameters = $parameters;

        return $violation;
    }
}
