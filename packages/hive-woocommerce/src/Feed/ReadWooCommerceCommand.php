<?php

declare(strict_types=1);

namespace Yiggle\HiveWooCommerce\Feed;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Yiggle\HiveWooCommerce\Client\WooCommerceRefusal;

/**
 * @internal
 */
#[AsCommand(name: 'hive:woocommerce:read', description: 'Bring the stock and prices of WooCommerce into Hive.')]
final class ReadWooCommerceCommand extends Command
{
    public function __construct(
        private readonly WooCommerceFeed $feed,
    ) {
        parent::__construct();
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        try {
            $reports = $this->feed->run();
        } catch (WooCommerceRefusal $refusal) {
            $io->error($refusal->getMessage());

            return Command::FAILURE;
        }
        foreach ($reports as $what => $report) {
            $io->success(\sprintf('%s: %d changed, %d the same.', ucfirst($what), $report->changed, $report->unchanged));
            if ($report->unknown !== []) {
                $io->note(\sprintf('Not in the catalogue: %s', implode(', ', $report->unknown)));
            }
        }

        return Command::SUCCESS;
    }
}
