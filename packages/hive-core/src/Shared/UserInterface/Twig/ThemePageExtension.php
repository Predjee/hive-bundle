<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\UserInterface\Twig;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * `hive_page_template()`, the project's page every page of the bundle extends, and `hive_heading(offset)`, the element of a
 * heading that many levels below the first one.
 *
 * @internal
 */
final class ThemePageExtension extends AbstractExtension
{
    public function __construct(
        #[Autowire(param: 'yiggle_hive.theme.heading_level')]
        private readonly int $headingLevel = 2,
        #[Autowire(param: 'yiggle_hive.theme.page_template')]
        private readonly ?string $pageTemplate = null,
    ) {
    }

    #[\Override]
    public function getFunctions(): array
    {
        return [
            new TwigFunction('hive_heading', fn (int $offset = 0): string => 'h' . min(6, max(1, $this->headingLevel + $offset))),
            new TwigFunction('hive_page_template', fn (): ?string => $this->pageTemplate),
        ];
    }
}
