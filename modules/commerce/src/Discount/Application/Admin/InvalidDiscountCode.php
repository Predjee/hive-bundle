<?php

declare(strict_types=1);

namespace Yiggle\Hive\Discount\Application\Admin;

use Yiggle\Hive\Shared\Application\Admin\Input\InputError;
use Yiggle\Hive\Shared\Application\Admin\Input\RejectedInputInterface;

/**
 * The message is an `admin` translation key, the property the field the editor has to change.
 *
 * @internal
 */
final class InvalidDiscountCode extends \InvalidArgumentException implements RejectedInputInterface
{
    /**
     * @param array<string, string|int> $parameters
     */
    private function __construct(
        string $translationKey,
        public readonly string $property,
        public readonly array $parameters,
    ) {
        parent::__construct($translationKey);
    }

    /**
     * @param array<string, string|int> $parameters placeholders of the message, such as `{max}`
     */
    public static function at(string $property, string $translationKey, array $parameters = []): self
    {
        return new self($translationKey, $property, $parameters);
    }

    #[\Override]
    public function errors(): array
    {
        return [new InputError($this->property, $this->getMessage(), $this->parameters)];
    }
}
