<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Mail\Composition;

use Yiggle\Hive\Form\Domain\FieldType\FieldTypeRegistryInterface;
use Yiggle\Hive\Form\Domain\FieldType\FileAnswerInterface;
use Yiggle\Hive\Form\Domain\FieldType\FileUploadAdminMail;
use Yiggle\Hive\Form\Domain\FieldType\KnownAnswerFieldTypeInterface;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Form\Domain\Model\StepField;
use Yiggle\Hive\Notification\Application\Mail\Template\MailVariableBuilder;
use Yiggle\Hive\Submission\Application\Security\UrlOrigin;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Upload\Application\Download\FileDownloadUrlGeneratorInterface;
use Yiggle\Hive\Upload\Domain\Model\FileReference;

/**
 * @internal
 */
final readonly class MailAnswers
{
    public function __construct(
        private MailVariableBuilder $variables,
        private FieldTypeRegistryInterface $fieldTypes,
        private ?FileDownloadUrlGeneratorInterface $downloads = null,
    ) {
    }

    /**
     * @param array<string, array<string, mixed>> $visibleData
     *
     * @return list<array{label: string, value: string, width: int, files: list<array{name: string, url: string|null}>|null}>
     */
    public function fields(FormInterface $form, SubmissionInterface $submission, array $visibleData, bool $isAdmin): array
    {
        $fields = [];
        foreach ($form->getSteps() as $step) {
            $stepData = $visibleData[$step->getUuid()] ?? null;
            if (\is_array($stepData)) {
                $fields = [...$fields, ...$this->stepFields($step, $stepData, $submission, $isAdmin)];
            }
        }

        return $fields;
    }

    /**
     * @param array<mixed> $stepData
     *
     * @return list<array{label: string, value: mixed, width: int, files: mixed}>
     */
    private function stepFields(Step $step, array $stepData, SubmissionInterface $submission, bool $isAdmin): array
    {
        $fields = [];
        foreach ($step->getStepFields() as $stepField) {
            $name = $stepField->getField()->getName();
            if ($this->inMail($stepField, $isAdmin) && \array_key_exists($name, $stepData)) {
                $fields[] = $this->field($stepField, $stepData[$name], $submission, $isAdmin);
            }
        }

        return $fields;
    }

    private function inMail(StepField $stepField, bool $isAdmin): bool
    {
        if ($isAdmin) {
            return $stepField->isIncludeInAdminMail();
        }
        $type = $stepField->getField()->getType();

        return $stepField->isIncludeInCustomerMail() && ! ($this->fieldTypes->has($type) && $this->fieldTypes->get($type) instanceof KnownAnswerFieldTypeInterface);
    }

    /**
     * @return array{label: string, value: mixed, width: int, files: mixed}
     */
    private function field(StepField $stepField, mixed $answer, SubmissionInterface $submission, bool $isAdmin): array
    {
        $field = $stepField->getField();

        return [
            'label' => $field->getLabel() ?: $field->getName(),
            'value' => $this->variables->displayValue($field, $answer),
            'width' => $stepField->getWidth() ?: 12,
            'files' => $this->fileLinks($field->getType(), $field->getConfig(), $answer, $submission, $isAdmin),
        ];
    }

    /**
     * @param array<string, array<string, mixed>> $visibleData
     * @return list<FileReference>
     */
    public function attachments(FormInterface $form, array $visibleData): array
    {
        $attachments = [];
        foreach ($form->getSteps() as $step) {
            foreach ($step->getStepFields() as $stepField) {
                $field = $stepField->getField();
                if ($this->fileAnswer($field->getType())?->adminMail($field->getConfig()) === FileUploadAdminMail::Attachment) {
                    $attachments = [...$attachments, ...FileReference::listFrom($visibleData[$step->getUuid()][$field->getName()] ?? null)];
                }
            }
        }

        return $attachments;
    }

    /**
     * The customer only sees file names.
     *
     * @param array<string, mixed> $config
     * @return list<array{name: string, url: string|null}>|null
     */
    private function fileLinks(string $type, array $config, mixed $value, SubmissionInterface $submission, bool $isAdmin): ?array
    {
        $files = $this->fileAnswer($type);
        if ($files === null) {
            return null;
        }

        $origin = UrlOrigin::of($submission->getReturnUrl());

        return array_map(fn (FileReference $file): array => [
            'name' => $file->name,
            'url' => $isAdmin && $files->adminMail($config) !== FileUploadAdminMail::Attachment ? $this->downloads?->generate($submission->getUuid(), $file->id, $origin) : null,
        ], FileReference::listFrom($value));
    }

    private function fileAnswer(string $type): ?FileAnswerInterface
    {
        $handler = $this->fieldTypes->has($type) ? $this->fieldTypes->get($type) : null;

        return $handler instanceof FileAnswerInterface ? $handler : null;
    }
}
