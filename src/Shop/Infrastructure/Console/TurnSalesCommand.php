<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Console;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Yiggle\Hive\Shop\Application\Sale\SaleTurns;

/**
 * @internal
 */
#[AsCommand(name: 'yiggle:hive:turn-sales', description: 'Show sales that began or ended in lists, in the search and on cached pages.')]
final class TurnSalesCommand extends Command
{
    public function __construct(
        private readonly SaleTurns $turns,
    ) {
        parent::__construct();
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeln(\sprintf('%d sale(s) began or ended.', $this->turns->run()));

        return Command::SUCCESS;
    }
}
