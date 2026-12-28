<?php

declare(strict_types=1);

namespace Yiggle\Hive\Upload\Application\Storage;

use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Upload\Domain\Model\FileReference;

/**
 * @internal Moves the uploads of a finished form from temporary storage to the submission.
 */
final readonly class UploadFinalizer
{
    public const string FIELD_TYPE = 'file_upload';

    public function __construct(
        private FileStorageInterface $storage,
        private LoggerInterface $logger = new NullLogger(),
    ) {
    }

    /**
     * Files wait a day; a visitor who comes back after that has to add them again.
     *
     * @param array<string, array<string, mixed>> $data visible answers, keyed by step uuid
     */
    public function isOneGone(FormInterface $form, array $data): bool
    {
        return array_any($this->files($form, $data), fn (FileReference $file): bool => ! $this->storage->hasTemporary($file->id));
    }

    /**
     * Only a copy, so nothing is lost when the submission is refused after all.
     *
     * @param array<string, array<string, mixed>> $data
     */
    public function keep(FormInterface $form, array $data, string $submissionUuid): void
    {
        foreach ($this->files($form, $data) as $file) {
            $this->storage->copyToSubmission($file->id, $submissionUuid);
        }
    }

    /**
     * The submission was not stored, so its copies belong to nobody.
     */
    public function undo(string $submissionUuid): void
    {
        $this->quietly(fn () => $this->storage->deleteSubmissionFiles($submissionUuid));
    }

    /**
     * The submission is stored. What stays behind is purged with the unfinished uploads.
     *
     * @param array<string, array<string, mixed>> $data
     */
    public function tidy(FormInterface $form, array $data): void
    {
        foreach ($this->files($form, $data) as $file) {
            $this->quietly(fn () => $this->storage->deleteTemporary($file->id));
        }
    }

    /**
     * @param \Closure(): void $do
     */
    private function quietly(\Closure $do): void
    {
        try {
            $do();
        } catch (\Throwable $exception) {
            $this->logger->warning('Yiggle Hive: an uploaded file could not be cleaned up.', [
                'exception' => $exception,
            ]);
        }
    }

    /**
     * @param array<string, array<string, mixed>> $data
     *
     * @return list<FileReference>
     */
    private function files(FormInterface $form, array $data): array
    {
        $files = [];
        foreach ($form->getSteps() as $step) {
            foreach ($step->getStepFields() as $stepField) {
                $field = $stepField->getField();
                if ($field->getType() === self::FIELD_TYPE) {
                    $files = [...$files, ...FileReference::listFrom($data[$step->getUuid()][$field->getName()] ?? null)];
                }
            }
        }

        return $files;
    }
}
