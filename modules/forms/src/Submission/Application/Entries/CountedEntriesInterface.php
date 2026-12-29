<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Entries;

use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * What a submission holds more than one of, such as participants or seats, to make something for each.
 *
 * @api
 * @use-only
 */
interface CountedEntriesInterface
{
    /**
     * The repeatable groups and the questions for a number of a form.
     *
     * @return array<string, string> label by the name of the field
     */
    public function questions(FormInterface $form): array;

    /**
     * @param string|null $question the name of the field, null for the submission as a whole
     *
     * @return list<CountedEntry> empty when it was not asked or not answered
     */
    public function of(SubmissionInterface $submission, ?string $question): array;

    /**
     * What was chosen once for all of them, from the option sources of questions outside a group.
     *
     * @return array<string, array<string, string>> labels by value, by source
     */
    public function choices(SubmissionInterface $submission): array;
}
