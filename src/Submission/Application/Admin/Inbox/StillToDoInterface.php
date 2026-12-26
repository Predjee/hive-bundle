<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Admin\Inbox;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Such a submission stays under *To do* until that work is done, even when it is marked as handled.
 *
 * @internal
 */
#[AutoconfigureTag]
interface StillToDoInterface
{
    /**
     * @return list<string> uuids of the form's submissions with work left
     */
    public function stillToDoOf(string $formUuid): array;
}
