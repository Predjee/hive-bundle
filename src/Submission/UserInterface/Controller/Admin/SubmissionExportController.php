<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Form\Application\Admin\GrantedForms;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;
use Yiggle\Hive\Submission\Application\Export\ExportFilterFactory;
use Yiggle\Hive\Submission\Application\Export\ExportRows;
use Yiggle\Hive\Submission\Application\Export\SubmissionExportFilter;
use Yiggle\Hive\Submission\UserInterface\Http\ExportDownload;

/**
 * Excel needs ext-zip. Without filters a form with payments exports paid submissions only.
 *
 * @internal
 */
#[AsController]
final readonly class SubmissionExportController
{
    private const array FILTER_KEYS = ['statuses', 'filters', 'from', 'to', 'minTotal', 'maxTotal'];

    public function __construct(
        private GrantedForms $forms,
        private ExportFilterFactory $filters,
        private ExportRows $rows,
        private ExportDownload $download,
    ) {
    }

    #[Route('/admin/api/hive/forms/{id}/submissions.{format}', name: 'hive_admin_export_submissions_csv', requirements: [
        'format' => 'csv|xlsx',
    ], methods: ['GET'])]
    #[RequiresPermission(SubmissionAdminKeys::EXPORT_SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function __invoke(string $id, string $format, Request $request): Response
    {
        $form = $this->forms->get($id, SubmissionAdminKeys::EXPORT_SECURITY_CONTEXT, PermissionTypes::VIEW);
        try {
            $filter = $this->filter($form, $request);
        } catch (\InvalidArgumentException $exception) {
            return new JsonResponse([
                'message' => $exception->getMessage(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        [$headers, $rows] = $this->rows->of($form, $filter);

        return $this->download->send('export', $form->getTitle(), $form->getUuid(), $headers, $rows, $format === 'xlsx');
    }

    /**
     * @throws \InvalidArgumentException when a value is not valid for this form
     */
    private function filter(FormInterface $form, Request $request): SubmissionExportFilter
    {
        $asked = array_any(self::FILTER_KEYS, static fn (string $key): bool => $request->query->has($key));

        return $this->filters->fromQuery($form, $asked ? $request->query->all() : [
            'statuses' => $this->filters->defaultStatuses($form),
        ]);
    }
}
