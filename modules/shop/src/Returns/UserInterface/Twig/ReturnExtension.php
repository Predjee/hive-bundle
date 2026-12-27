<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\UserInterface\Twig;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Environment;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;
use Yiggle\Hive\Returns\Application\CustomerReturns;
use Yiggle\Hive\Returns\Application\ReturnLink;

/**
 * @internal
 */
final class ReturnExtension extends AbstractExtension
{
    public function __construct(
        private readonly CustomerReturns $returns,
        private readonly UrlGeneratorInterface $urls,
        private readonly RequestStack $requests,
        #[Autowire(param: 'kernel.default_locale')]
        private readonly string $defaultLocale,
    ) {
    }

    #[\Override]
    public function getFunctions(): array
    {
        return [new TwigFunction('hive_return_link', $this->link(...), [
            'needs_environment' => true,
            'is_safe' => ['html'],
        ])];
    }

    /**
     * Nothing while customers cannot announce a return on the site.
     */
    public function link(Environment $twig): string
    {
        return $this->returns->areOffered() ? $twig->render('@YiggleHive/returns/_link.html.twig', [
            'url' => $this->urls->generate(ReturnLink::START, [
                '_locale' => $this->requests->getMainRequest()?->getLocale() ?? $this->defaultLocale,
            ]),
        ]) : '';
    }
}
