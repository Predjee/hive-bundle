<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Form\Application\Admin\FormAdminPermissions;
use Yiggle\Hive\Form\Application\Admin\GrantedForms;
use Yiggle\Hive\Form\Application\Admin\Version\FormVersionList;
use Yiggle\Hive\Form\Application\Publishing\LiveForm;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Repository\FormRepositoryInterface;
use Yiggle\Hive\Form\Domain\Repository\FormVersionRepositoryInterface;
use Yiggle\Hive\Form\UserInterface\Admin\Resource\StepResource;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;

/**
 * What visitors got before. Putting one back is a normal save of its steps.
 *
 * @internal
 */
#[Route('/admin/api/hive/forms/{id}/versions')]
final class FormVersionsAdminController extends AbstractController
{
    public function __construct(
        private readonly FormRepositoryInterface $forms,
        private readonly FormVersionRepositoryInterface $versions,
        private readonly FormVersionList $list,
        private readonly LiveForm $liveForm,
        private readonly GrantedForms $grantedForms,
    ) {
    }

    #[Route('', name: 'hive_form_versions', methods: ['GET'])]
    #[RequiresPermission(FormAdminPermissions::SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function list(string $id): JsonResponse
    {
        return $this->json([
            'versions' => $this->list->of($this->form($id)),
        ]);
    }

    /**
     * Its steps, as the form itself gives them.
     */
    #[Route('/{number}', name: 'hive_form_version', requirements: [
        'number' => '\d+',
    ], methods: ['GET'])]
    #[RequiresPermission(FormAdminPermissions::SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function detail(string $id, int $number): JsonResponse
    {
        $form = $this->form($id);
        $version = $this->versions->find($form, $number) ?? throw $this->createNotFoundException();

        return $this->json([
            'steps' => array_map(StepResource::fromEntity(...), $this->liveForm->at($version, $form)->formSteps()->ordered()),
        ]);
    }

    private function form(string $id): FormInterface
    {
        $this->grantedForms->require($id, FormAdminPermissions::SECURITY_CONTEXT, PermissionTypes::VIEW);

        return $this->forms->findByUuid($id) ?? throw $this->createNotFoundException();
    }
}
