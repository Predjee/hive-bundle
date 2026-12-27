<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Assisted;

use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * An editor fills in a form for somebody else, such as a customer on the phone.
 *
 * @api
 * @use-only
 */
interface AssistedEntryInterface
{
    /**
     * The user id of the editor who fills in this form now; null when a visitor does.
     */
    public function editorOf(string $formUuid): ?int;

    /**
     * It was for this one: what is filled in next is a visitor's again.
     */
    public function finish(SubmissionInterface $submission): void;
}
