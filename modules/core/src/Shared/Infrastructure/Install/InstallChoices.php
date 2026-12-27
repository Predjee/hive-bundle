<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Install;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Yiggle\Hive\Shared\Application\Install\InstallChoiceInterface;

/**
 * Everything that can be ticked: the bundle's own modules and what the bridges connect that the site has installed.
 *
 * @internal
 */
final readonly class InstallChoices
{
    /**
     * @param iterable<InstallChoiceInterface> $bridges
     */
    public function __construct(
        #[AutowireIterator(InstallChoiceInterface::class)]
        private iterable $bridges = [],
    ) {
    }

    /**
     * @return array<string, InstallChoiceInterface> by key
     */
    public function bridges(): array
    {
        $bridges = [];
        foreach ($this->bridges as $bridge) {
            $bridges[$bridge->key()] ??= $bridge;
        }

        return array_diff_key($bridges, array_column(Module::cases(), 'name', 'value'));
    }

    /**
     * @param list<string> $keys
     *
     * @throws \InvalidArgumentException naming what can be chosen
     */
    public function plan(array $keys, HouseStyleAnswers $style = new HouseStyleAnswers()): InstallPlan
    {
        $bridges = $this->bridges();
        $modules = $chosen = [];
        foreach ($keys as $key) {
            $module = Module::tryFrom($key);
            if ($module !== null) {
                $modules[] = $module;
            } else {
                $chosen[] = $bridges[$key] ?? throw new \InvalidArgumentException(\sprintf('--modules takes %s, not "%s".', implode(', ', [...array_column(Module::cases(), 'value'), ...array_keys($bridges)]), $key));
            }
        }

        return InstallPlan::of($modules, $chosen, $style);
    }
}
