<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Job;

use Yiggle\Hive\Catalog\Domain\AttributeType\InvalidAttributeInput;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;

/**
 * @internal
 */
final class ItemRefused extends \RuntimeException
{
    /**
     * @param array<string, string|int> $parameters
     */
    public function __construct(
        public readonly string $reason,
        public readonly array $parameters = [],
    ) {
        parent::__construct($reason);
    }

    /**
     * The catalogue's own refusals keep their reason.
     */
    public static function from(CatalogRuleViolation|InvalidAttributeInput $refused): self
    {
        return new self($refused->getMessage(), $refused->parameters);
    }
}
