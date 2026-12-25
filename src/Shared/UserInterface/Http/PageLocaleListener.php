<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\UserInterface\Http;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Contracts\Translation\LocaleAwareInterface;

/**
 * The bundle's own pages have no Sulu page behind them, so Sulu translates them in the webspace's default language. An
 * address that names a language is translated in that one. Runs right after Sulu's listener.
 *
 * @internal
 */
#[AsEventListener(event: KernelEvents::REQUEST, priority: 13)]
final readonly class PageLocaleListener
{
    private const string PREFIX = '/_hive/';

    public function __construct(
        #[Autowire(service: 'translator')]
        private LocaleAwareInterface $translator,
    ) {
    }

    public function __invoke(RequestEvent $event): void
    {
        $request = $event->getRequest();
        $locale = $request->attributes->get('_locale');
        if ($event->isMainRequest() && \is_string($locale) && str_starts_with($request->getPathInfo(), self::PREFIX)) {
            $this->translator->setLocale($locale);
        }
    }
}
