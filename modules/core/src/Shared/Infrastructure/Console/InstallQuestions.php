<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Console;

use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Yiggle\Hive\Shared\Application\Install\InstallChoiceInterface;
use Yiggle\Hive\Shared\Infrastructure\Install\HostConfiguration;
use Yiggle\Hive\Shared\Infrastructure\Install\HouseStyleAnswers;
use Yiggle\Hive\Shared\Infrastructure\Install\InstallChoices;
use Yiggle\Hive\Shared\Infrastructure\Install\InstallPlan;
use Yiggle\Hive\Shared\Infrastructure\Install\Module;

/**
 * What the site uses and how it looks, from the command's options or asked.
 *
 * @internal
 */
final readonly class InstallQuestions
{
    public const string MODULES = 'modules';

    public function __construct(
        private InstallChoices $choices,
        private HouseStyleQuestions $style,
        private HostConfiguration $configuration,
        private TickList $list = new TickList(),
    ) {
    }

    /**
     * @throws \InvalidArgumentException
     */
    public function fromOptions(InputInterface $input): ?InstallPlan
    {
        $modules = $input->getOption(self::MODULES);

        return \is_string($modules) ? $this->choices->plan(array_values(array_filter(array_map(trim(...), explode(',', $modules)), static fn (string $key): bool => $key !== '')), $this->style->fromOptions($input)) : null;
    }

    /**
     * What the site has already stays ticked, so running it again adds modules.
     *
     * @throws \InvalidArgumentException
     */
    public function ask(InputInterface $input, OutputInterface $output): InstallPlan
    {
        $io = new SymfonyStyle($input, $output);
        $bridges = $this->choices->bridges();
        $isNew = $this->configuration->file() === null;
        $has = $isNew ? [] : $this->configuration->modules();
        $labels = array_combine(array_column(Module::cases(), 'value'), array_map(static fn (Module $module): string => $module->label(), Module::cases()));
        $needs = array_combine(array_keys($labels), array_map(static fn (Module $module): array => array_column($module->needs(), 'value'), Module::cases()));
        $keys = $this->list->ask('Which modules would you like to install?', new Ticks([...$labels, ...array_map(static fn (InstallChoiceInterface $bridge): string => $bridge->label(), $bridges)], $needs, $isNew ? [Module::Forms->value] : $has, $has), $input, $output);
        $output->writeln(['', '<fg=green>Composer gets what they need.</>']);

        return $this->choices->plan($keys, $this->configuration->hasHouseStyle() ? new HouseStyleAnswers() : $this->style->ask($io));
    }
}
