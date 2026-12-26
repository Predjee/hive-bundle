<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\UserInterface\Http;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Contracts\Translation\LocaleAwareInterface;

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

    private const string LOCALE = '/^[a-z]{2,3}(?:_[A-Za-z0-9]{2,8})*$/D';

    public function __construct(
        #[Autowire(service: 'translator')]
        private LocaleAwareInterface $translator,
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
            $request->setLocale($locale);
            $this->translator->setLocale($locale);
        }
    }

    private function asked(Request $request): ?string
    {
        $locale = $request->query->all()['_locale'] ?? null;

        return \is_string($locale) && preg_match(self::LOCALE, $locale) === 1 ? $locale : null;
    }
}
