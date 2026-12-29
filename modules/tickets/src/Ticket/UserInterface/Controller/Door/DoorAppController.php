<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\UserInterface\Controller\Door;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Ticket\UserInterface\Door\DoorFiles;

/**
 * The files of the app. They hold nothing about anybody.
 *
 * @internal
 */
#[AsController]
final readonly class DoorAppController
{
    private const int A_YEAR = 31_536_000;

    public function __construct(
        private DoorFiles $files,
    ) {
    }

    #[Route('/_hive/door-app/{version}/{file}', name: 'hive_door_file', requirements: [
        'version' => '[0-9a-f]{16}',
        'file' => '[a-zA-Z./-]+',
    ], methods: ['GET'])]
    public function file(string $version, string $file): Response
    {
        $content = $this->files->all()[$file] ?? null;
        if ($content === null || $version !== $this->files->version()) {
            throw new NotFoundHttpException();
        }

        return $this->answer($content, pathinfo($file, \PATHINFO_EXTENSION))->setPublic()->setMaxAge(self::A_YEAR)->setImmutable();
    }

    /**
     * Keeps the app on the phone. It may do so for the page of the door, wherever a site has that.
     */
    #[Route('/_hive/door-app/worker.js', name: 'hive_door_worker', methods: ['GET'])]
    public function worker(Request $request): Response
    {
        $version = $this->files->version();
        $app = [
            'version' => $version,
            'files' => array_map(static fn (string $file): string => $request->getBaseUrl() . '/_hive/door-app/' . $version . '/' . $file, array_keys($this->files->all())),
        ];
        $response = $this->answer('const APP = ' . json_encode($app, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES) . ";\n" . $this->files->worker(), 'js');
        $response->headers->set('Service-Worker-Allowed', '/');
        $response->headers->set('Cache-Control', 'no-cache');

        return $response;
    }

    private function answer(string $content, string $type): Response
    {
        return new Response($content, Response::HTTP_OK, [
            'Content-Type' => DoorFiles::TYPES[$type],
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
