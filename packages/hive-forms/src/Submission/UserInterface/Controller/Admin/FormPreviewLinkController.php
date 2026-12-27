<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\UriSigner;
use Symfony\Component\HttpKernel\Attribute\Cache;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Form\Application\Admin\FormAdminPermissions;
use Yiggle\Hive\Form\Application\Admin\GrantedForms;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Submission\UserInterface\Controller\Website\FormPreviewController;
use Yiggle\Hive\Submission\UserInterface\Preview\FormPreviewAccess;

/**
 * The path is built by hand: the admin kernel does not load the website routes, and Sulu serves both on one host.
 *
 * @internal
 */
#[Cache(public: false, noStore: true)]
#[Route('/admin/api/hive/forms/{id}/preview-link', name: 'hive_admin_form_preview_link', methods: ['GET'])]
final class FormPreviewLinkController extends AbstractController
{
    public function __construct(
        private readonly FormPreviewAccess $access,
        #[Autowire(service: 'yiggle_hive.uri_signer')]
        private readonly UriSigner $uriSigner,
        private readonly GrantedForms $grantedForms,
    ) {
    }

    #[RequiresPermission(FormAdminPermissions::SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function __invoke(Request $request, string $id): JsonResponse
    {
        $form = $this->grantedForms->get($id, FormAdminPermissions::SECURITY_CONTEXT, PermissionTypes::VIEW);
        $url = $request->getSchemeAndHttpHost() . FormPreviewController::PATH . rawurlencode($form->getUuid());

        return new JsonResponse([
            'url' => $this->uriSigner->sign($url, $this->access->linkExpiresAt()),
        ]);
    }
}
