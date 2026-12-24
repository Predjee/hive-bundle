<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin;

use Yiggle\Hive\Catalog\Domain\AttributeType\InvalidAttributeInput;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Shared\Application\Admin\Input\InputError;
use Yiggle\Hive\Shared\Application\Admin\Input\RejectedInputInterface;

/**
 * A change the editor sent that a catalogue rule or a property's type refuses.
 *
 * @internal
 */
final class RejectedCatalogChange extends \InvalidArgumentException implements RejectedInputInterface
{
    private function __construct(
        private readonly InputError $error,
        \Throwable $refusal,
    ) {
        parent::__construct($refusal->getMessage(), 0, $refusal);
    }

    public static function of(CatalogRuleViolation|InvalidAttributeInput $refusal): self
    {
        $property = $refusal instanceof CatalogRuleViolation ? $refusal->property : 'values';

        return new self(new InputError($property, $refusal->getMessage(), $refusal->parameters), $refusal);
    }

    #[\Override]
    public function errors(): array
    {
        return [$this->error];
    }
}
