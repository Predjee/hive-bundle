<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Sulu\Rights;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * @internal
 */
#[AsCommand(name: self::NAME, description: 'Give a user role every right of Yiggle Hive it has no setting for yet, so its menus show.')]
final class GrantRightsCommand extends Command
{
    public const string NAME = 'yiggle:hive:grant-rights';

    public function __construct(
        private readonly HiveRights $rights,
        private readonly EntityManagerInterface $em,
    ) {
        parent::__construct();
    }

    #[\Override]
    protected function configure(): void
    {
        $this->addArgument('role', InputArgument::OPTIONAL, 'The name of the role under Settings > User roles; not needed when there is one.')
            ->setHelp('Rights an administrator set or took away on the role stay as they are. Run it again after switching on another part, such as the shop.');
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $roles = $this->rights->roles();
        $name = $input->getArgument('role') ?? $this->chosen($io, array_map(strval(...), array_keys($roles)));
        $role = \is_string($name) ? $roles[$name] ?? null : null;
        if ($role === null) {
            $io->error($roles === [] ? 'There is no user role yet: make one under Settings > User roles, or with sulu:security:role:create.' : \sprintf('Name one of the roles: %s.', implode(', ', array_keys($roles))));

            return Command::FAILURE;
        }
        $granted = $this->rights->grantAll($role);
        $this->em->flush();
        $granted === [] ? $io->success(\sprintf('The role "%s" has a setting for everything already.', $role->getName())) : $io->success(\sprintf('The role "%s" may now use: %s. Users see the menus after a reload.', $role->getName(), HiveRights::named($granted)));

        return Command::SUCCESS;
    }

    /**
     * @param list<string> $names
     */
    private function chosen(SymfonyStyle $io, array $names): mixed
    {
        return \count($names) > 1 ? $io->choice('Which role?', $names) : $names[0] ?? null;
    }
}
