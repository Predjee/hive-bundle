<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Access;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Decides for some gates whether they open: those whose key it knows. Tickets are one way to come in; a receipt, a badge or a
 * number plate can be another.
 *
 * @api
 */
#[AutoconfigureTag]
interface AccessPointsInterface
{
    /**
     * Null when the key is of no gate of yours, so the next one is asked.
     */
    public function answer(AccessRequest $request): ?AccessAnswer;
}
