<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Controller\Admin;

use Psr\Clock\ClockInterface;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Form\Application\Admin\GrantedForms;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Submission\Application\Admin\Results\AnswerResults;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;

/**
 * @internal
 */
final class AnswerResultsController extends AbstractController
{
    public function __construct(
        private readonly GrantedForms $grantedForms,
        private readonly AnswerResults $results,
        private readonly ClockInterface $clock,
    ) {
    }

    #[Route('/admin/api/hive/forms/{id}/results', name: 'hive_form_results', methods: ['GET'])]
    #[RequiresPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function __invoke(string $id, Request $request): JsonResponse
    {
        $form = $this->grantedForms->get($id, SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW);
        $days = $request->query->getInt('days');

        return new JsonResponse($this->results->of(
            $form,
            $days > 0 ? $this->clock->now()->modify(\sprintf('-%d days', min($days, 3660))) : null,
            $request->getLocale(),
        ));
    }
}
