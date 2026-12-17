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
#[AutoconfigureTag(self::TAG)]
interface AdminDigestNoteInterface
{
    public const string TAG = 'yiggle_hive.admin_digest_note';

    /**
     * @return list<TranslatableInterface>
     */
    public function notesFor(FormInterface $form): array;
}
