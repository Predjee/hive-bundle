<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Sulu\Security;

use Sulu\Component\Security\Authentication\UserInterface;
use Sulu\Component\Security\Authentication\UserRepositoryInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Yiggle\Hive\Shared\Application\Admin\Security\EditorsInterface;

/**
 * @internal
 */
final readonly class SuluEditors implements EditorsInterface
{
    public function __construct(
        private UserRepositoryInterface $users,
        private ?TokenStorageInterface $tokenStorage = null,
    ) {
    }

    #[\Override]
    public function current(): ?int
    {
        $user = $this->tokenStorage?->getToken()?->getUser();

        return $user instanceof UserInterface ? $user->getId() : null;
    }

    #[\Override]
    public function all(): array
    {
        $names = [];
        foreach ($this->users->findBy([
            'enabled' => true,
            'locked' => false,
        ]) as $user) {
            if ($user instanceof UserInterface) {
                $names[$user->getId()] = $user->getFullName();
            }
        }
        natcasesort($names);

        return $names;
    }

    #[\Override]
    public function namesOf(array $userIds): array
    {
        if ($userIds === []) {
            return [];
        }

        $names = [];
        foreach ($this->users->findUsersById($userIds) as $user) {
            if ($user instanceof UserInterface) {
                $names[$user->getId()] = $user->getFullName();
            }
        }

        return $names;
    }
}
