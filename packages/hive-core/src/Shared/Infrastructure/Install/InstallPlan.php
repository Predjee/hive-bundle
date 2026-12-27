<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Install;

use Yiggle\Hive\Shared\Application\Install\InstallBlock;
use Yiggle\Hive\Shared\Application\Install\InstallChoiceInterface;

/**
 * What the answers come down to together: the configuration, and what is left to do.
 *
 * @internal
 */
final readonly class InstallPlan
{
    /**
     * @param list<Module>         $modules
     * @param array<string, mixed> $configuration under `yiggle_hive`
     * @param list<string>         $nextSteps
     * @param list<string>         $answers       as options of the command
     */
    private function __construct(
        private array $modules,
        public array $configuration,
        public array $nextSteps,
        public array $answers,
    ) {
    }

    /**
     * @return list<string> the composer packages it needs that are not there
     */
    public function missingPackages(): array
    {
        return Packages::missing(array_column($this->modules, 'value'));
    }

    /**
     * @param list<Module>                 $modules what they need comes along
     * @param list<InstallChoiceInterface> $bridges
     *
     * @throws \InvalidArgumentException when the answers do not go together
     */
    public static function of(array $modules, array $bridges = [], HouseStyleAnswers $style = new HouseStyleAnswers()): self
    {
        if ($modules === [] && $bridges === []) {
            throw new \InvalidArgumentException('Choose at least one module.');
        }
        $modules = Module::withNeeds($modules);
        $configuration = self::switches($modules);
        $steps = array_merge(...array_map(static fn (Module $module): array => $module->nextSteps(), $modules));
        foreach ($bridges as $bridge) {
            self::requireOne($bridge, $modules);
            $configuration = array_replace_recursive($configuration, $bridge->configuration());
            $steps = [...$steps, ...$bridge->nextSteps()];
        }
        $keys = [...array_column($modules, 'value'), ...array_map(static fn (InstallChoiceInterface $bridge): string => $bridge->key(), $bridges)];

        return new self($modules, $configuration + $style->configuration(), $steps, ['--modules=' . implode(',', $keys), ...$style->options()]);
    }

    /**
     * @param list<Module> $modules
     *
     * @return array<string, mixed>
     */
    private static function switches(array $modules): array
    {
        $switches = [];
        foreach (array_filter($modules, static fn (Module $module): bool => $module !== Module::Forms) as $module) {
            $switches[$module->value]['enabled'] = true;
        }
        // Forms are on by themselves, and a site without the package has no such option.
        return \in_array(Module::Forms, $modules, true) || ! Packages::has(Module::Forms->value) ? $switches : [
            Module::Forms->value => [
                'enabled' => false,
            ],
            ...$switches,
        ];
    }

    /**
     * @param list<Module> $modules
     */
    private static function requireOne(InstallChoiceInterface $bridge, array $modules): void
    {
        $own = match ($bridge->block()) {
            InstallBlock::Pim => Module::Catalog,
            InstallBlock::Shop => Module::Shop,
            InstallBlock::Warehouse => Module::Picking,
            InstallBlock::Crm => Module::Crm,
        };
        // A PIM fills the catalogue of this site; the others take the place of the module.
        if ($own !== Module::Catalog && \in_array($own, $modules, true)) {
            throw new \InvalidArgumentException(\sprintf('"%s" and "%s" do the same: choose one.', $own->value, $bridge->key()));
        }
    }
}
