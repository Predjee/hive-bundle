<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Form\Type;

use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Domain\Model\FileKind;
use Yiggle\Hive\Upload\Application\Storage\FileStorageInterface;
use Yiggle\Hive\Upload\Application\Storage\UploadOwnershipInterface;
use Yiggle\Hive\Upload\Domain\Model\FileReference;

/**
 * Stores the files a visitor uploads in a step and checks them against the field's limits. Files uploaded earlier are
 * posted back as ids and must belong to the visitor's session.
 *
 * @internal
 */
final readonly class UploadReceiver
{
    public function __construct(
        private FileStorageInterface $storage,
        private UploadOwnershipInterface $ownership,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * Never more than the limit, as extra files would only fill the temporary storage.
     *
     * @param list<FileReference> $files the files kept from earlier
     * @return array{list<FileReference>, list<string>} the files and the error messages
     */
    public function receive(array $files, mixed $uploads, UploadLimits $limits): array
    {
        $errors = [];
        foreach (\is_array($uploads) ? $uploads : [$uploads] as $upload) {
            if (! $upload instanceof UploadedFile) {
                continue;
            }
            if (\count($files) >= $limits->maxFiles) {
                $errors[] = $this->tooMany($limits);
                break;
            }
            $error = $this->check($upload, $limits);
            if ($error !== null) {
                $errors[] = $error;
                continue;
            }
            $files[] = $this->store($upload);
        }

        if (\count($files) > $limits->maxFiles) {
            $errors[] = $this->tooMany($limits);
            $files = \array_slice($files, 0, $limits->maxFiles);
        }

        return [$files, $errors];
    }

    /**
     * @param FormInterface<mixed> $form
     * @param array<string, mixed> $data
     * @return list<FileReference>
     */
    public function keptFiles(FormInterface $form, array $data): array
    {
        $previous = [];
        foreach (FileReference::listFrom($form->getData()) as $file) {
            $previous[$file->id] = $file;
        }

        $remove = array_map(strval(...), \is_array($data['remove'] ?? null) ? $data['remove'] : []);
        $kept = [];
        foreach (\is_array($data['kept'] ?? null) ? $data['kept'] : [] as $id) {
            $id = (string) $id;
            if (preg_match(FileReference::ID_PATTERN, $id) !== 1 || \in_array($id, $remove, true) || isset($kept[$id])) {
                continue;
            }

            $file = $previous[$id] ?? $this->ownership->get($id);
            if ($file !== null && $this->storage->hasTemporary($id)) {
                $kept[$id] = $file;
            }
        }

        return array_values($kept);
    }

    private function tooMany(UploadLimits $limits): string
    {
        return $this->message('count', [
            '%count%' => $limits->maxFiles,
        ]);
    }

    private function store(UploadedFile $upload): FileReference
    {
        $file = FileReference::create($upload->getClientOriginalName(), (int) $upload->getSize(), (string) $upload->getMimeType());
        $this->storage->storeTemporary($file->id, $upload->getPathname());
        $this->ownership->own($file);

        return $file;
    }

    private function check(UploadedFile $upload, UploadLimits $limits): ?string
    {
        if (! $upload->isValid()) {
            return \in_array($upload->getError(), [\UPLOAD_ERR_INI_SIZE, \UPLOAD_ERR_FORM_SIZE], true)
                ? $this->message('size', [
                    '%size%' => $limits->maxMegabytes(),
                ])
                : $this->message('failed');
        }

        if ((int) $upload->getSize() > $limits->maxBytes) {
            return $this->message('size', [
                '%size%' => $limits->maxMegabytes(),
            ]);
        }

        // getMimeType() looks at the content; the client-sent type and the extension alone are not trusted.
        if (! FileKind::accepts($limits->kinds, (string) $upload->getMimeType(), $upload->getClientOriginalExtension())) {
            return $this->message('type', [
                '%name%' => $upload->getClientOriginalName(),
            ]);
        }

        return null;
    }

    /**
     * @param array<string, int|string> $parameters
     */
    private function message(string $key, array $parameters = []): string
    {
        return $this->translator->trans('yiggle_hive.upload.validation.' . $key, $parameters, 'yiggle_hive');
    }
}
