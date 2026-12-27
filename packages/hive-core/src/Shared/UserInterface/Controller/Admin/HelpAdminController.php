<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Shared\Application\Admin\Help\HelpFact;
use Yiggle\Hive\Shared\Application\Admin\Help\HelpFacts;
use Yiggle\Hive\Shared\Application\Admin\Help\HelpIntro;
use Yiggle\Hive\Shared\Application\Admin\Help\HelpLink;
use Yiggle\Hive\Shared\Application\Admin\Help\HelpSubject;
use Yiggle\Hive\Shared\Application\Admin\Help\HelpTopic;

/**
 * The help of one screen, asked for when its panel opens: whoever may open the screen may read it, and a fact's link
 * is left out for whom may not open where it leads.
 *
 * @internal
 */
#[AsController]
final readonly class HelpAdminController
{
    public function __construct(
        private HelpFacts $help,
        private SecurityCheckerInterface $securityChecker,
    ) {
    }

    #[Route('/admin/api/hive/help/{view}', name: 'hive_help', requirements: [
        'view' => '[a-z0-9_.]+',
    ], methods: ['GET'])]
    public function __invoke(string $view, Request $request): JsonResponse
    {
        HelpIntro::isHive($view) || throw new NotFoundHttpException();
        $help = $this->help->views()[$view] ?? null;
        if ($help !== null) {
            $this->securityChecker->hasPermission($help->securityContext, PermissionTypes::VIEW) || throw new AccessDeniedHttpException();
        }
        $id = $request->query->get('id');

        return new JsonResponse([
            'intro' => HelpIntro::keyOf($view),
            'topics' => array_map(self::topic(...), $help === null ? [] : $help->topics),
            'facts' => $help === null ? [] : array_map($this->fact(...), $this->help->facts($view, new HelpSubject(\is_string($id) && $id !== '' ? $id : null))),
        ]);
    }

    /**
     * @return array{title: string, steps: list<string>}
     */
    private static function topic(HelpTopic $topic): array
    {
        return [
            'title' => $topic->titleKey(),
            'steps' => $topic->stepKeys(),
        ];
    }

    /**
     * @return array{key: string, parameters: array<string, string|int>, swatch: ?string, link: ?array{view: string, label: string, attributes: array<string, string>}}
     */
    private function fact(HelpFact $fact): array
    {
        $link = $fact->link instanceof HelpLink && $this->securityChecker->hasPermission($fact->link->securityContext, PermissionTypes::VIEW) ? $fact->link : null;

        return [
            'key' => $fact->key,
            'parameters' => $fact->parameters,
            'swatch' => $fact->swatch,
            'link' => $link === null ? null : [
                'view' => $link->view,
                'label' => $link->label,
                'attributes' => $link->attributes,
            ],
        ];
    }
}
