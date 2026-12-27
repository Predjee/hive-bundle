<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Admin\Agreement;

/**
 * What is left out stays as it is.
 *
 * @internal
 */
final class PriceAgreementInput extends CoveringInput
{
    public ?string $name = null;

    /**
     * @var list<array<string, mixed>>|null each with `from` and `value`, such as `8,50` or `10%`
     */
    public ?array $steps = null;

    public ?bool $active = null;
}
