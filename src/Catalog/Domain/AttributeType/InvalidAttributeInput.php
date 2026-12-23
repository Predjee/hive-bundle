<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\AttributeType;

/**
 * Settings or a value an editor entered that the type refuses. The message is an `admin` translation key.
 *
 * @api
 */
final class InvalidAttributeInput extends \InvalidArgumentException
{
    /**
     * @var array<string, string|int>
     */
    public array $parameters = [];

    /**
     * @param array<string, string|int> $parameters placeholders of the message, such as `{max}`
     */
    public static function because(string $translationKey, array $parameters = []): self
    {
        $exception = new self($translationKey);
        $exception->parameters = $parameters;

        return $exception;
    }
}
