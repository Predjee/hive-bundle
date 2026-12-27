<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Admin\Help;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/**
 * The help of every screen, from all contexts together.
 *
 * @internal
 */
final readonly class HelpFacts
{
    /**
     * @param iterable<HelpFactsProviderInterface> $providers
     */
    public function __construct(
        #[AutowireIterator(HelpFactsProviderInterface::class)]
        private iterable $providers = [],
    ) {
    }

    /**
     * @return array<string, HelpView> by view name
     */
    public function views(): array
    {
        $views = [];
        foreach ($this->providers as $provider) {
            foreach ($provider->views() as $view) {
                $views[$view->name] = isset($views[$view->name]) ? $views[$view->name]->with($view) : $view;
            }
        }

        return $views;
    }

    /**
     * @return list<HelpFact>
     */
    public function facts(string $view, HelpSubject $subject): array
    {
        $facts = [];
        foreach ($this->providers as $provider) {
            foreach ($provider->views() as $named) {
                if ($named->name === $view) {
                    $facts = [...$facts, ...$provider->facts($view, $subject)];
                }
            }
        }

        return $facts;
    }
}
