<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\UserInterface\Controller\Admin;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsSchema;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsScreenDenied;

/**
 * Like Sulu's form metadata it holds definitions, no data; the values and what may be changed come with the resource.
 *
 * @internal
 */
#[AsController]
final readonly class SettingsSchemaAdminController
{
    public function __construct(
        private SettingsSchema $schema,
    ) {
    }

    #[Route('/admin/api/hive/settings-schema/{screen}', name: 'hive_settings_schema', methods: ['GET'], requirements: [
        'screen' => '[a-z0-9_]+',
    ])]
    public function __invoke(string $screen, Request $request): JsonResponse
    {
        try {
            $schema = $this->schema->of($screen, $request->getLocale()) ?? throw new NotFoundHttpException();
        } catch (SettingsScreenDenied $denied) {
            throw new AccessDeniedHttpException($denied->getMessage(), $denied);
        }

        $response = new JsonResponse($schema);
        $response->setPrivate();

        return $response;
    }
}
