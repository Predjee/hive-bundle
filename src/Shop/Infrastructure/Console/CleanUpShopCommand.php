<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Console;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Yiggle\Hive\Shop\Application\Cleanup\ShopCleanup;

/**
 * @internal
 */
#[AsCommand(name: 'yiggle:hive:clean-shop', description: 'Delete unused carts, and prices of products that no longer exist.')]
final class CleanUpShopCommand extends Command
{
    public function __construct(
        private readonly ShopCleanup $cleanup,
    ) {
        parent::__construct();
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $removed = $this->cleanup->run();
        $output->writeln(\sprintf('Deleted %d unused cart(s) and the prices of %d removed product(s).', $removed['carts'], $removed['products']));

        return Command::SUCCESS;
    }
}
