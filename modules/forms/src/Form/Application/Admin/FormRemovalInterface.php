<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Admin;

use Yiggle\Hive\Shared\Domain\Refusal\RefusedChangeInterface;

/**
 * Asked before a form goes for good, with everything that was sent with it.
 *
 * @internal
 */
interface FormRemovalInterface
{
    /**
     * @throws RefusedChangeInterface when something of it has to be kept
     */
    public function assertFormMayGo(string $formUuid): void;
}
