<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\UserInterface\Controller\Door;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Shared\UserInterface\Http\SameSite;
use Yiggle\Hive\Ticket\Application\Gate\GatePhones;
use Yiggle\Hive\Ticket\UserInterface\Door\DoorRoute;
use Yiggle\Hive\Ticket\UserInterface\Door\PhoneAtDoor;
use Yiggle\Hive\Ticket\UserInterface\Door\PhoneCookie;

/**
 * Connects a phone to a door, and lets it go again.
 *
 * @internal
 */
#[AsController]
final readonly class PhoneController
{
    public function __construct(
        private GatePhones $phones,
        private PhoneAtDoor $phone,
    ) {
    }

    /**
     * `{key, name}`, the key from the link.
     */
    #[Route(DoorRoute::PATH . '/phone', name: 'hive_door_connect', requirements: DoorRoute::REQUIREMENTS, defaults: DoorRoute::DEFAULTS, methods: ['POST'])]
    public function connect(string $gate, Request $request): JsonResponse
    {
        SameSite::require($request);
        $token = $this->phones->connect($gate, $request->getPayload()->getString('key'), $request->getPayload()->getString('name')) ?? throw new UnauthorizedHttpException('Door');
        $response = new JsonResponse(null, Response::HTTP_NO_CONTENT);
        PhoneCookie::keep($request, $response, $gate, $token);

        return $response;
    }

    #[Route(DoorRoute::PATH . '/phone', name: 'hive_door_disconnect', requirements: DoorRoute::REQUIREMENTS, defaults: DoorRoute::DEFAULTS, methods: ['DELETE'])]
    public function disconnect(string $gate, Request $request): JsonResponse
    {
        $this->phones->disconnect($this->phone->of($request));
        $response = new JsonResponse(null, Response::HTTP_NO_CONTENT);
        PhoneCookie::forget($response, $gate);

        return $response;
    }
}
