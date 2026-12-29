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
     * @param array<string, mixed> $configuration under `yiggle_hive`
     * @param list<string>         $nextSteps
     * @param list<Service>        $services
     */
    private function __construct(
        public array $configuration,
        public array $nextSteps,
        public array $services,
    ) {
    }

    /**
     * @param list<Module>                 $modules what they need comes along
     * @param list<InstallChoiceInterface> $bridges
     * @param list<Service>                $services what they work for comes along
     * @param bool                         $ownAddresses `/cart` in place of `/_hive/en/cart`
     * @param list<Module>                 $has what the site used already, so there is nothing left to do for it
     *
     * @throws \InvalidArgumentException when the answers do not go together
     */
    public static function of(array $modules, array $bridges = [], HouseStyleAnswers $style = new HouseStyleAnswers(), array $services = [], bool $ownAddresses = false, array $has = []): self
    {
        $modules = [...$modules, ...array_map(static fn (Service $service): Module => $service->module(), $services)];
        if ($modules === [] && $bridges === []) {
            throw new \InvalidArgumentException('Choose at least one module.');
        }
        $modules = Module::withNeeds($modules);
        $configuration = self::switches($modules);
        $new = array_values(array_filter($modules, static fn (Module $module): bool => ! \in_array($module, $has, true)));
        $steps = array_merge(...array_map(static fn (Module $module): array => $module->nextSteps($modules), $new));
        foreach ($bridges as $bridge) {
            self::requireOne($bridge, $modules);
            $configuration = array_replace_recursive($configuration, $bridge->configuration());
            $steps = [...$steps, ...$bridge->nextSteps()];
        }

        if (\in_array(Module::Commerce, $new, true) && ! array_any($services, static fn (Service $service): bool => $service->module() === Module::Commerce)) {
            $steps[] = 'To take payments, run this installer again with --services=mollie or stripe, unless you have one';
        }
        $steps = [...$steps, ...array_map(static fn (Service $service): string => $service->nextStep(), $services)];

        $pages = $ownAddresses ? OwnAddresses::of($modules) : [];

        return new self($configuration + $style->configuration() + array_filter([
            'pages' => $pages,
        ]), $steps, $services);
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
        // Forms are on by themselves.
        return \in_array(Module::Forms, $modules, true) ? $switches : [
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
