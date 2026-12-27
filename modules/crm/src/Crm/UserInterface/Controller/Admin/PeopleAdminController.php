<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Crm\Application\Admin\ContactFamily;
use Yiggle\Hive\Crm\Application\Admin\CrmAdminKeys;
use Yiggle\Hive\Crm\Application\People\PeopleInterface;
use Yiggle\Hive\Crm\Application\People\Person;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;

/**
 * Finds a contact to choose or to merge with.
 *
 * @internal
 */
#[AsController]
#[RequiresPermission(CrmAdminKeys::CONTACTS_SECURITY_CONTEXT, PermissionTypes::VIEW)]
final readonly class PeopleAdminController
{
    private const int LIMIT = 8;

    /**
     * One letter finds everybody.
     */
    private const int SHORTEST = 2;

    public function __construct(
        private PeopleInterface $people,
    ) {
    }

    #[Route('/admin/api/hive/people', name: 'hive_people', methods: ['GET'])]
    public function __invoke(Request $request): JsonResponse
    {
        $term = trim($request->query->getString('search'));
        $found = mb_strlen($term) < self::SHORTEST ? [] : $this->people->search($term, self::LIMIT);

        return new JsonResponse([
            'people' => array_map(static fn (Person $person): array => ContactFamily::row($person), $found),
        ]);
    }
}
