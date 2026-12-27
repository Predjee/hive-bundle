<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Infrastructure\Console;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Yiggle\Hive\Notification\Application\Mail\Message\SendAdminDigests;

/**
 * For hosts without `symfony/scheduler`, from a daily cron line.
 *
 * @internal
 */
#[AsCommand(name: 'yiggle:hive:send-digests', description: 'Send the daily summary of new submissions of every form that wants one.')]
final class SendAdminDigestsCommand extends Command
{
    public function __construct(
        private readonly MessageBusInterface $bus,
    ) {
        parent::__construct();
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->bus->dispatch(new SendAdminDigests());

        return Command::SUCCESS;
    }
}
