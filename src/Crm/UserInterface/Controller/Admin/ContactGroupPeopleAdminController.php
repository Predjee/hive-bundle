<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Crm\Application\Admin\CrmAdminKeys;
use Yiggle\Hive\Crm\Application\Consent\MailConsents;
use Yiggle\Hive\Crm\Application\Groups\GroupMembers;
use Yiggle\Hive\Crm\Application\People\PeopleInterface;
use Yiggle\Hive\Crm\Domain\Model\ContactGroup;
use Yiggle\Hive\Crm\Domain\Repository\ContactGroupRepositoryInterface;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Submission\UserInterface\Http\ExportDownload;

/**
 * Who is in a group now, on the screen and as a file.
 *
 * @internal
 */
#[AsController]
#[RequiresPermission(CrmAdminKeys::CONTACTS_SECURITY_CONTEXT, PermissionTypes::VIEW)]
final readonly class ContactGroupPeopleAdminController
{
    private const int DEFAULT_LIMIT = 20;

    private const int MAX_LIMIT = 100;

    private const string FOR_MAILING = 'mailing';

    public function __construct(
        private ContactGroupRepositoryInterface $groups,
        private GroupMembers $members,
        private PeopleInterface $people,
        private MailConsents $consents,
        private ExportDownload $download,
        private TranslatorInterface $translator,
    ) {
    }

    #[Route('/admin/api/hive/contact-group-people', name: 'hive_contact_group_people_list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $ids = $this->members->of($this->group($request->query->getString('group')));
        $limit = min(self::MAX_LIMIT, max(1, $request->query->getInt('limit', self::DEFAULT_LIMIT)));
        $page = max(1, $request->query->getInt('page', 1));
        $shown = \array_slice($ids, ($page - 1) * $limit, $limit);
        $mailed = $this->consents->whoMayBeMailed(null);

        return new JsonResponse([
            '_embedded' => [
                CrmAdminKeys::RESOURCE_KEY_GROUP_PEOPLE => array_map(function (string $id) use ($mailed): array {
                    $person = $this->people->find($id);

                    return [
                        'id' => $id,
                        'name' => $person->name ?? '–',
                        'email' => $person?->email,
                        'mayBeMailed' => \in_array($id, $mailed, true),
                    ];
                }, $shown),
            ],
            'total' => \count($ids),
            'page' => $page,
            'pages' => max(1, (int) ceil(\count($ids) / $limit)),
            'limit' => $limit,
        ]);
    }

    /**
     * `?for=mailing` holds only who may be mailed, each with the link that stops it.
     */
    #[Route('/admin/api/hive/contact-groups/{id}/download', name: 'hive_contact_group_download', methods: ['GET'])]
    public function download(string $id, Request $request): Response
    {
        $group = $this->group($id);
        $isMailing = $request->query->getString('for') === self::FOR_MAILING;
        $ids = $isMailing ? array_values(array_intersect($this->members->of($group), $this->consents->whoMayBeMailed(null))) : $this->members->of($group);
        $headers = array_map(fn (string $key): string => $this->translator->trans('yiggle_hive.crm.group.people.' . $key, [], 'admin', $request->getLocale()), ['name', 'email', ...($isMailing ? ['stop_link'] : [])]);

        return $this->download->send('contacts', $group->getName(), $group->getId(), $headers, $this->rows($ids, $isMailing));
    }

    /**
     * @param list<string> $ids
     *
     * @return \Generator<int, list<string|null>>
     */
    private function rows(array $ids, bool $isMailing): \Generator
    {
        foreach ($ids as $id) {
            $person = $this->people->find($id);
            if ($person !== null) {
                yield [$person->name, $person->email, ...($isMailing ? [$this->consents->linkOf($id)] : [])];
            }
        }
    }

    private function group(string $id): ContactGroup
    {
        return $this->groups->get($id) ?? throw new NotFoundHttpException();
    }
}
