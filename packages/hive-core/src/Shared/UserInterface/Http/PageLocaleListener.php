<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\UserInterface\Http;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Translation\LocaleSwitcher;
use Yiggle\Hive\Shared\Application\Locale\KnownLocale;

/**
 * The bundle's own pages have no Sulu page behind them, so Sulu translates them in the webspace's default language. An
 * address that names a language, in its path or as `?_locale=`, is translated in that one. Runs right after Sulu's
 * listener.
 *
 * @internal
 */
#[AsEventListener(event: KernelEvents::REQUEST, priority: 13)]
final readonly class PageLocaleListener
{
    private const string PREFIX = '/_hive/';

    public function __construct(
        private LocaleSwitcher $locales,
    ) {
    }

    public function __invoke(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if (! $event->isMainRequest() || ! str_starts_with($request->getPathInfo(), self::PREFIX)) {
            return;
        }

        $locale = $request->attributes->get('_locale') ?? $this->asked($request);
        if (\is_string($locale)) {
            KnownLocale::is($locale) || throw new NotFoundHttpException(\sprintf('There is no language "%s".', $locale));
            $request->setLocale($locale);
            $this->locales->setLocale($locale);
        }
    }

    private function asked(Request $request): ?string
    {
        $locale = $request->query->all()['_locale'] ?? null;

        return \is_string($locale) && KnownLocale::is($locale) ? $locale : null;
    }
}
