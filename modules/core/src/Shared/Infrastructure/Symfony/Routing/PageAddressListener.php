<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Symfony\Routing;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\RequestContext;

/**
 * Links on a page lead to the addresses of the website it is on. Right after the router, which knows the website by then.
 *
 * @internal
 */
#[AsEventListener(event: KernelEvents::REQUEST, priority: 31)]
final readonly class PageAddressListener
{
    public function __construct(
        private PageAddresses $addresses,
        private SitePlacesInterface $places,
        #[Autowire(service: 'router.request_context')]
        private RequestContext $context,
    ) {
    }

    public function __invoke(RequestEvent $event): void
    {
        $place = $event->isMainRequest() ? $this->places->current($event->getRequest()) : null;
        if ($place === null) {
            return;
        }
        foreach ($this->addresses->all() as $page => $locales) {
            foreach (array_keys($locales) as $locale) {
                $own = $this->addresses->at($page, $locale, $place->webspace);
                // A webspace can have the same language at two addresses; the visitor stays at this one.
                $here = array_find($own, static fn (string $path): bool => $place->prefix !== '' && str_starts_with($path, $place->prefix));
                $this->context->setParameter(PageRoutes::placeholder($page, $locale), $here ?? $own[0] ?? PageRoutes::underHive($page, $locale));
            }
        }
    }
}
