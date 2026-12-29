<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Console;

use Symfony\Component\Console\Input\InputInterface;
use Yiggle\Hive\Shared\Application\Install\InstallChoiceInterface;
use Yiggle\Hive\Shared\Infrastructure\Install\HostConfiguration;
use Yiggle\Hive\Shared\Infrastructure\Install\HostPackages;
use Yiggle\Hive\Shared\Infrastructure\Install\HouseStyleAnswers;
use Yiggle\Hive\Shared\Infrastructure\Install\InstallChoices;
use Yiggle\Hive\Shared\Infrastructure\Install\InstallPlan;
use Yiggle\Hive\Shared\Infrastructure\Install\Module;
use Yiggle\Hive\Shared\Infrastructure\Install\OwnAddresses;
use Yiggle\Hive\Shared\Infrastructure\Install\Service;

/**
 * What the site uses and how it looks, from the command's options or asked.
 *
 * @internal
 */
final readonly class InstallQuestions
{
    public const string MODULES = 'modules';

    public const string SERVICES = 'services';

    public const string ADDRESSES = 'addresses';

    public function __construct(
        private InstallChoices $choices,
        private HouseStyleQuestions $style,
        private HostConfiguration $configuration,
        private HostPackages $packages,
        private TickList $list = new TickList(),
    ) {
    }

    /**
     * @throws \InvalidArgumentException
     */
    public function fromOptions(InputInterface $input): ?InstallPlan
    {
        $modules = self::listed($input, self::MODULES);
        $services = self::listed($input, self::SERVICES);

        return $modules === null && $services === null ? null : $this->choices->plan($modules ?? $this->configuration->modules(), $this->style->fromOptions($input), $services ?? [], $input->getOption(self::ADDRESSES) === true, $this->has());
    }

    /**
     * @return list<string>|null null when the option is not given
     */
    private static function listed(InputInterface $input, string $option): ?array
    {
        $keys = $input->getOption($option);

        return \is_string($keys) ? array_values(array_filter(array_map(trim(...), explode(',', $keys)), static fn (string $key): bool => $key !== '')) : null;
    }

    /**
     * What the site has already stays ticked, so running it again adds modules.
     *
     * @throws \InvalidArgumentException
     */
    public function ask(HiveStyle $io): InstallPlan
    {
        $bridges = $this->choices->bridges();
        $has = $this->has();
        $isNew = $has === [];
        $labels = array_combine(array_column(Module::cases(), 'value'), array_map(static fn (Module $module): string => $module->label(), Module::cases()));
        $needs = array_combine(array_keys($labels), array_map(static fn (Module $module): array => array_column($module->needs(), 'value'), Module::cases()));
        $hints = array_combine(array_keys($labels), array_map(static fn (Module $module): string => $module->hint(), Module::cases()));
        $keys = $this->list->ask('Which modules would you like to install?', new Ticks([...$labels, ...array_map(static fn (InstallChoiceInterface $bridge): string => $bridge->label(), $bridges)], $needs, $isNew ? [Module::Forms->value] : $has, $has, $hints), $io);

        $services = $this->askServices($keys, $io);

        $style = $this->configuration->hasHouseStyle() ? new HouseStyleAnswers() : $this->style->ask($io);

        return $this->choices->plan($keys, $style, $services, $this->wantsAddresses($keys, $io), $has);
    }

    /**
     * @return list<string> the modules the site used already
     */
    private function has(): array
    {
        return $this->configuration->file() === null ? [] : $this->configuration->modules();
    }

    /**
     * A site that has them keeps to them, and gets one for what is new.
     *
     * @param list<string> $keys
     */
    private function wantsAddresses(array $keys, HiveStyle $io): bool
    {
        $pages = OwnAddresses::of(Module::withNeeds(array_values(array_filter(array_map(Module::tryFrom(...), $keys)))));
        if ($pages === [] || $this->configuration->hasAddresses()) {
            return $pages !== [];
        }
        $io->section('Addresses');
        $io->explain(\sprintf('Your visitors see pages such as %s. They can have addresses that fit your site, in place of /_hive/en/%s.', implode(' and ', \array_slice(array_column($pages, '*'), 0, 2)), array_key_first($pages)));

        return $io->confirm('Give the pages addresses of your site?');
    }

    /**
     * Only for what was chosen: a site without a shop sends no parcels.
     *
     * @param list<string> $keys
     *
     * @return list<string>
     */
    private function askServices(array $keys, HiveStyle $io): array
    {
        $answers = [];
        foreach (Module::withNeeds(array_values(array_filter(array_map(Module::tryFrom(...), $keys)))) as $module) {
            $offered = array_column(Service::ofModule($module), null, 'value');
            if ($offered === []) {
                continue;
            }
            $has = array_keys(array_filter($offered, $this->packages->has(...)));
            $labels = array_map(static fn (Service $service): string => $service->label(), $offered);
            array_push($answers, ...array_diff($this->list->ask(Service::question($module), new Ticks($labels, [], $has, $has, array_map(static fn (Service $service): string => $service->hint(), $offered)), $io), $has));
        }

        return $answers;
    }
}
