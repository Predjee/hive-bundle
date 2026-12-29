<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\UserInterface\Controller\Door;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Environment;
use Yiggle\Hive\Ticket\UserInterface\Door\DoorFiles;
use Yiggle\Hive\Ticket\UserInterface\Door\DoorRoute;
use Yiggle\Hive\Ticket\UserInterface\Door\DoorTexts;

/**
 * The page of the app. It is the same for every door and holds nothing about anybody, so a phone can keep it.
 *
 * @internal
 */
#[AsController]
final readonly class DoorPageController
{
    public function __construct(
        private Environment $twig,
        private UrlGeneratorInterface $urls,
        private DoorFiles $files,
        private DoorTexts $texts,
    ) {
    }

    #[Route(DoorRoute::PAGE, name: 'hive_door', requirements: [
        '_locale' => DoorRoute::REQUIREMENTS['_locale'],
    ], methods: ['GET'])]
    #[Route(DoorRoute::PATH, name: 'hive_door_of', requirements: DoorRoute::REQUIREMENTS, methods: ['GET'])]
    public function __invoke(Request $request): Response
    {
        $locale = $request->getLocale();

        return new Response($this->twig->render('@YiggleHive/ticket/door.html.twig', [
            'locale' => str_replace('_', '-', $locale),
            'version' => $this->files->version(),
            'door' => [
                'page' => $this->urls->generate('hive_door', [
                    '_locale' => $locale,
                ]),
                'api' => $request->getBaseUrl() . str_replace('{_locale}', $locale, DoorRoute::PAGE),
                'worker' => $this->urls->generate('hive_door_worker'),
                'texts' => $this->texts->in($locale),
            ],
        ]), Response::HTTP_OK, [
            'Cache-Control' => 'no-cache, private',
            'X-Robots-Tag' => 'noindex',
            'Referrer-Policy' => 'no-referrer',
        ]);
    }
}
