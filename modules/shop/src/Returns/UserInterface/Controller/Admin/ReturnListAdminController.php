<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Form\Application\Admin\FormAccessInterface;
use Yiggle\Hive\Returns\Application\Admin\ReturnRows;
use Yiggle\Hive\Returns\Application\Admin\ReturnsAdminKeys;
use Yiggle\Hive\Returns\Domain\Model\CustomerReturn;
use Yiggle\Hive\Returns\Domain\Repository\ReturnRepositoryInterface;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\UserInterface\Admin\ListAnswer;
use Yiggle\Hive\Shared\UserInterface\Admin\ListQuery;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;

/**
 * @internal
 */
#[AsController]
final readonly class ReturnListAdminController
{
    private const int LATEST = 500;

    public function __construct(
        private ReturnRepositoryInterface $returns,
        private ReturnRows $rows,
        private FormAccessInterface $access,
    ) {
    }

    #[Route('/admin/api/hive/returns', name: 'hive_returns_list', methods: ['GET'])]
    #[RequiresPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function __invoke(#[MapQueryString] ListQuery $list, Request $request): JsonResponse
    {
        $seen = array_filter($this->returns->latest(self::LATEST), fn (CustomerReturn $return): bool => $this->access->isGranted($return->getOrder()->getSubmission()->getForm()->getUuid(), SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW));

        return ListAnswer::searched(ReturnsAdminKeys::RESOURCE_KEY, $this->rows->of(array_values($seen), $request->getLocale()), $list);
    }
}
