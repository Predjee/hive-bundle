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
     * @param list<string> $services
     * @param list<string> $has the modules the site used already
     *
     * @throws \InvalidArgumentException naming what can be chosen
     */
    public function plan(array $keys, HouseStyleAnswers $style = new HouseStyleAnswers(), array $services = [], bool $ownAddresses = false, array $has = []): InstallPlan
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

        return InstallPlan::of($modules, $chosen, $style, array_map(self::service(...), $services), $ownAddresses, array_values(array_filter(array_map(Module::tryFrom(...), $has))));
    }

    private static function service(string $key): Service
    {
        return Service::tryFrom($key) ?? throw new \InvalidArgumentException(\sprintf('--services takes %s, not "%s".', implode(', ', array_column(Service::cases(), 'value')), $key));
    }
}
