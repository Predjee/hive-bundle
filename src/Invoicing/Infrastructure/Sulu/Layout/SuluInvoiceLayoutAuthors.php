<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Infrastructure\Sulu\Layout;

use Sulu\Component\Security\Authentication\UserInterface;
use Sulu\Component\Security\Authentication\UserRepositoryInterface;
use Yiggle\Hive\Invoicing\Application\Admin\Layout\InvoiceLayoutAuthorsInterface;

/**
 * @internal
 */
final readonly class SuluInvoiceLayoutAuthors implements InvoiceLayoutAuthorsInterface
{
    public function __construct(
        private UserRepositoryInterface $users,
    ) {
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
