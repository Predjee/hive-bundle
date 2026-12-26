<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Mail\Port;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Contracts\Translation\TranslatableInterface;
use Yiggle\Hive\Form\Domain\Model\FormInterface;

/**
 * Adds a line about work left on the form to its daily summary; a summary is only mailed for new submissions.
 *
 * @internal
 */
#[AutoconfigureTag]
interface AdminDigestNoteInterface
{
    /**
     * @return list<TranslatableInterface>
     */
    public function notesFor(FormInterface $form): array;
}
