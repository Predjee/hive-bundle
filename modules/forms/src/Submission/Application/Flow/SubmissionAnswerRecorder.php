<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Flow;

use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Submission\Application\FieldValue\DateAnswer;
use Yiggle\Hive\Submission\Application\Search\AnswerSearchText;
use Yiggle\Hive\Submission\Application\Search\ChoiceAnswers;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Submission\Domain\Repository\FormDefinitionRecordsInterface;
use Yiggle\Hive\Upload\Application\Storage\UploadFinalizer;

/**
 * Records the answers on a new submission against the questions as the visitor saw them, with the uploaded files moved
 * to the submission and the text the inbox searches.
 *
 * @internal
 */
final readonly class SubmissionAnswerRecorder
{
    public function __construct(
        private AnswerSearchText $searchText,
        private ChoiceAnswers $choices,
        private ?UploadFinalizer $uploads = null,
        private ?FormDefinitionRecordsInterface $definitions = null,
    ) {
    }

    /**
     * @param array<string, mixed> $submittedData answers per step uuid
     *
     * @throws SubmittedDataRejected when an uploaded file is not there any more
     */
    public function record(Submission $submission, FormInterface $form, array $submittedData): void
    {
        if ($this->definitions !== null) {
            $submission->answeredAgainst($this->definitions->current($form));
        }
        if ($this->uploads?->isOneGone($form, $submittedData) === true) {
            throw new SubmittedDataRejected('yiggle_hive.upload.validation.gone');
        }
        $answers = DateAnswer::storable($submittedData);
        $submission->recordAnswers($answers, $this->searchText->of($submission->getDefinition(), $answers), $this->choices->keysOf($submission->getDefinition(), $answers));
    }

    /**
     * @param array<string, mixed> $answers as stored, with the correction of an editor in it
     */
    public function correct(Submission $submission, array $answers): void
    {
        $submission->recordAnswers($answers, $this->searchText->of($submission->getDefinition(), $answers), $this->choices->keysOf($submission->getDefinition(), $answers), true);
    }
}
