<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Flow;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Fills parts of a form's pages with templates of the slice that implements it.
 *
 * @internal
 */
#[AutoconfigureTag]
interface FlowPartsInterface
{
    /**
     * @return array<value-of<FlowPart>, string> template by part
     */
    public function templates(): array;
}
