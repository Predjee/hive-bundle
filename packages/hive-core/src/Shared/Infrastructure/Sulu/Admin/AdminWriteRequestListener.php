<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Sulu\Admin;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * The admin API takes no form tokens: a POST must come as JSON or carry `X-Requested-With`, which a form on another
 * site cannot send, so CSRF protection does not hang on the host's SameSite cookie setting. A form cannot send the
 * other changing methods at all.
 *
 * @internal
 */
#[AsEventListener(event: KernelEvents::REQUEST, priority: 30)]
final readonly class AdminWriteRequestListener
{
    private const string PREFIX = '/admin/api/hive/';

    public function __invoke(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if (! $event->isMainRequest() || ! $request->isMethod('POST') || ! str_starts_with($request->getPathInfo(), self::PREFIX)) {
            return;
        }
        if (! $request->isXmlHttpRequest() && ! self::isJson($request)) {
            throw new AccessDeniedHttpException('A change to the admin API must be sent by the admin.');
        }
    }

    private static function isJson(Request $request): bool
    {
        return $request->getContentTypeFormat() === 'json';
    }
}
