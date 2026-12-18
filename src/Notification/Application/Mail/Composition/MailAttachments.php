<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Mail\Composition;

use Yiggle\Hive\Upload\Domain\Model\FileReference;

/**
 * Files uploaded with the submission, which the mail reads from storage, and files made for the mail.
 *
 * @internal
 */
final readonly class MailAttachments
{
    /**
     * @param list<FileReference> $uploads
     * @param list<MailFile>      $files
     */
    public function __construct(
        public array $uploads = [],
        public array $files = [],
    ) {
    }
}
