<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\UserInterface\Controller\Website;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Shared\Application\Access\AccessPointsInterface;
use Yiggle\Hive\Shared\Application\Access\AccessRequest;

/**
 * One address for every gate, of any make: it sends what it read and hears whether it opens.
 *
 * @internal
 */
#[AsController]
final readonly class AccessController
{
    /**
     * @param iterable<AccessPointsInterface> $points
     */
    public function __construct(
        #[AutowireIterator(AccessPointsInterface::class)]
        private iterable $points,
    ) {
    }

    /**
     * `{code, direction, id}` as JSON or as a form, with the key as bearer token or as the password of basic authentication.
     */
    #[Route('/_hive/access', name: 'hive_access', methods: ['POST'])]
    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->getPayload();
        $asked = new AccessRequest(self::key($request), trim($data->getString('code')), $data->getString('direction') === 'out', $data->getString('id') ?: null);
        foreach ($asked->key === '' ? [] : $this->points as $points) {
            $answer = $points->answer($asked);
            if ($answer !== null) {
                return self::say($answer->open, $answer->reason);
            }
        }

        return self::say(false, 'unknown_key', Response::HTTP_UNAUTHORIZED);
    }

    private static function say(bool $open, string $reason, int $status = Response::HTTP_OK): JsonResponse
    {
        return new JsonResponse([
            'open' => $open,
            'reason' => $reason,
        ], $status, [
            'Cache-Control' => 'no-store',
            ...($status === Response::HTTP_UNAUTHORIZED ? [
                'WWW-Authenticate' => 'Bearer',
            ] : []),
        ]);
    }

    private static function key(Request $request): string
    {
        $header = (string) $request->headers->get('Authorization');

        return stripos($header, 'Bearer ') === 0 ? trim(substr($header, 7)) : (string) $request->getPassword();
    }
}
