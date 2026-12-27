<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Application\Admin\FormAdminPermissions;
use Yiggle\Hive\Form\Application\Kind\DefaultFormKind;
use Yiggle\Hive\Form\Application\Kind\FormKindRegistry;
use Yiggle\Hive\Form\UserInterface\Admin\List\FormList;
use Yiggle\Hive\Form\UserInterface\Admin\List\FormListView;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;

/**
 * @internal
 */
final class FormListAdminController extends AbstractController
{
    public function __construct(
        private readonly FormList $list,
        private readonly TranslatorInterface $translator,
        private readonly FormKindRegistry $kinds = new FormKindRegistry(),
    ) {
    }

    /**
     * `?kind=` defaults to the bundle's own forms; `?editable=1` leaves out forms the editor may only view, for
     * pickers.
     */
    #[Route('/admin/api/hive/forms', name: 'hive_forms_list', methods: ['GET'])]
    #[RequiresPermission(FormAdminPermissions::SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function __invoke(Request $request): JsonResponse
    {
        $kind = $request->query->getString('kind', DefaultFormKind::KEY);
        if (! $this->kinds->has($kind)) {
            return $this->json([
                'message' => \sprintf('There is no form kind "%s".', $kind),
            ], 400);
        }

        $editable = $request->query->getBoolean('editable');
        // The screen filters with `chip`; Sulu's list builder stumbles over a filter it has no field for.
        $request->query->remove('filter');

        return $this->json([
            ...$this->list->page($kind, $editable, FormListView::fromQuery($request->query->getString('chip'))),
            'counts' => $this->counts($kind, $editable, $request->getLocale()),
        ]);
    }

    /**
     * @return list<array{key: string, label: string, count: int}>
     */
    private function counts(string $kind, bool $editable, string $locale): array
    {
        $counts = $this->list->counts($kind, $editable);

        return array_map(fn (FormListView $view): array => [
            'key' => $view->value,
            'label' => $this->translator->trans($view->label(), [], 'admin', $locale),
            'count' => $counts[$view->value],
        ], FormListView::cases());
    }
}
