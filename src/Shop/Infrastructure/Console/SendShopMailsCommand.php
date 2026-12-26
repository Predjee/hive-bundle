<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Console;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Yiggle\Hive\Shop\Application\Cart\Later\CartReminders;
use Yiggle\Hive\Shop\Application\Stock\StockAlerts;

/**
 * @internal
 */
#[AsCommand(name: 'yiggle:hive:send-shop-mails', description: 'Mail who waits for a product that is back in stock, and remind customers of a cart they left.')]
final class SendShopMailsCommand extends Command
{
    public function __construct(
        private readonly StockAlerts $alerts,
        private readonly CartReminders $reminders,
    ) {
        parent::__construct();
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->alerts->tellAll();
        $output->writeln(\sprintf('%d customer(s) reminded of their cart.', $this->reminders->remind()));

        return Command::SUCCESS;
    }
}
