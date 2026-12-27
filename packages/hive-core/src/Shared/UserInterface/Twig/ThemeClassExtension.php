<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\UserInterface\Twig;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;
use Yiggle\Hive\Shared\Application\Theme\ThemeHooksInterface;

/**
 * `hive_class(element, extra)`: the element's hook classes, the project's own classes for it and `extra`, so a
 * template is restyled by configuration instead of being overridden.
 *
 * @internal
 */
final class ThemeClassExtension extends AbstractExtension
{
    /**
     * @var array<string, string>|null hook classes by element key, merged on first use
     */
    private ?array $hooks = null;

    /**
     * @param iterable<ThemeHooksInterface> $contributions
     * @param array<string, string>         $classes       element => the project's classes
     */
    public function __construct(
        #[AutowireIterator(ThemeHooksInterface::class)]
        private readonly iterable $contributions = [],
        #[Autowire(param: 'yiggle_hive.theme.classes')]
        private readonly array $classes = [],
    ) {
    }

    #[\Override]
    public function getFunctions(): array
    {
        return [new TwigFunction('hive_class', $this->classFor(...))];
    }

    public function classFor(string $element, string $extra = ''): string
    {
        $parts = [$this->hooks()[$element] ?? '', $this->classes[$element] ?? '', $extra];

        return trim(implode(' ', array_filter($parts, static fn (string $part): bool => $part !== '')));
    }

    /**
     * @return array<string, string>
     */
    private function hooks(): array
    {
        if ($this->hooks !== null) {
            return $this->hooks;
        }
        $hooks = [];
        foreach ($this->contributions as $contribution) {
            foreach ($contribution->hooks() as $element => $classes) {
                if (isset($hooks[$element])) {
                    throw new \LogicException(\sprintf('The theme element "%s" is named twice; each element key belongs to one set of templates.', $element));
                }
                $hooks[$element] = $classes;
            }
        }

        return $this->hooks = $hooks;
    }
}
