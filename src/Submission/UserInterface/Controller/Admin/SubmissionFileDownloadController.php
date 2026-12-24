<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Form\Application\Admin\FormAccessInterface;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;
use Yiggle\Hive\Submission\Domain\Repository\SubmissionRepositoryInterface;
use Yiggle\Hive\Upload\Application\Storage\FileStorageInterface;
use Yiggle\Hive\Upload\Domain\Model\FileReference;

/**
 * The file must belong to the submission.
 *
 * @internal
 */
#[Route('/admin/api/hive/submissions/{submission}/files/{file}', name: 'hive_admin_submission_file', requirements: [
    'file' => '[a-f0-9]{32}',
], methods: ['GET'])]
final class SubmissionFileDownloadController extends AbstractController
{
    public function __construct(
        private readonly SubmissionRepositoryInterface $submissions,
        private readonly FileStorageInterface $storage,
        private readonly FormAccessInterface $formAccess,
    ) {
    }

    #[RequiresPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function __invoke(string $submission, string $file): StreamedResponse
    {
        $found = $this->submissions->findByUuid($submission) ?? throw new NotFoundHttpException();
        $this->formAccess->isGranted($found->getForm()->getUuid(), SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW) || throw new AccessDeniedHttpException();
        $reference = $this->find($found->getData(), $file) ?? throw new NotFoundHttpException();
        $stream = $this->storage->readStream($found->getUuid(), $reference->id) ?? throw new NotFoundHttpException();

        $response = new StreamedResponse(static function () use ($stream): void {
            fpassthru($stream);
            fclose($stream);
        });
        // Always a download with a neutral type, so an uploaded file is never rendered in the admin's browser.
        $response->headers->set('Content-Type', 'application/octet-stream');
        // The header rejects "/" and "\\" in names and "%" or non-ASCII in the fallback; "100%.pdf" must still download.
        $name = str_replace(['/', '\\'], '_', $reference->name);
        $response->headers->set('Content-Disposition', HeaderUtils::makeDisposition(
            HeaderUtils::DISPOSITION_ATTACHMENT,
            $name,
            preg_replace('/[^\x20-\x7E]|%/u', '_', $name) ?: 'file',
        ));
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function find(array $data, string $id): ?FileReference
    {
        foreach (self::references($data) as $reference) {
            if ($reference->id === $id) {
                return $reference;
            }
        }

        return null;
    }

    /**
     * @param array<mixed> $data answers per step
     *
     * @return iterable<FileReference> every uploaded file the answers hold
     */
    private static function references(array $data): iterable
    {
        foreach ($data as $answers) {
            foreach (\is_array($answers) ? $answers : [] as $value) {
                yield from FileReference::listFrom($value);
            }
        }
    }
}
