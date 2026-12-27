<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Mail\Port;

use Yiggle\Hive\Notification\Application\Mail\Composition\MailFile;

/**
 * The files an editor chose to send along, such as the terms.
 *
 * @internal
 */
interface MailDocumentsInterface
{
    /**
     * @param list<int>   $mediaIds
     * @param string|null $locale null for the site's own
     *
     * @return list<MailFile> one that no longer exists is left out
     */
    public function files(array $mediaIds, ?string $locale): array;
}
