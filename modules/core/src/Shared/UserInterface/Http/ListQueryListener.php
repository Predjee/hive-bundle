<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\UserInterface\Http;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Sulu's list builder puts `page`, `limit` and `filter` of an address in the query as they come, so an address that somebody typed or a stale
 * bookmark could end in a database error. What makes no sense falls back to the first page.
 *
 * @internal
 */
#[AsEventListener(event: KernelEvents::REQUEST, priority: 8)]
final readonly class ListQueryListener
{
    private const array MOST = [
        'page' => 1_000_000,
        'limit' => 1000,
    ];

    public function __invoke(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if (! str_starts_with($request->getPathInfo(), AdminValidationFailureListener::PATH)) {
            return;
        }
        foreach (self::MOST as $name => $most) {
            if ($request->query->has($name) && ! self::isCount($request, $name, $most)) {
                $request->query->remove($name);
            }
        }
        if (! \is_array($request->query->all()['filter'] ?? [])) {
            $request->query->remove('filter');
        }
    }

    private static function isCount(Request $request, string $name, int $most): bool
    {
        return filter_var($request->query->all()[$name], \FILTER_VALIDATE_INT, [
            'options' => [
                'min_range' => 1,
                'max_range' => $most,
            ],
        ]) !== false;
    }
}
