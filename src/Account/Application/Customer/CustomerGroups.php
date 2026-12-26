<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\Application\Customer;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Crm\Application\Groups\GroupMembers;
use Yiggle\Hive\Crm\Domain\Model\ContactGroup;
use Yiggle\Hive\Crm\Domain\Repository\ContactGroupRepositoryInterface;
use Yiggle\Hive\Form\Application\OptionSource\AsOptionSource;
use Yiggle\Hive\Form\Application\OptionSource\KnownChoicesInterface;
use Yiggle\Hive\Form\Application\OptionSource\OptionRequest;
use Yiggle\Hive\Form\Application\OptionSource\SourceOption;

/**
 * The groups of contacts a customer who is logged in belongs to, so a form asks regular customers something else.
 *
 * @internal
 */
#[AsOptionSource(self::KEY)]
final readonly class CustomerGroups implements KnownChoicesInterface
{
    public const string KEY = 'customer';

    public const string LIST = 'groups';

    public function __construct(
        private CurrentCustomerInterface $customer,
        private ContactGroupRepositoryInterface $groups,
        private GroupMembers $members,
        private TranslatorInterface $translator,
    ) {
    }

    #[\Override]
    public function lists(string $locale): array
    {
        return [
            self::LIST => $this->translator->trans('yiggle_hive.account.known_groups', [], 'admin', $locale),
        ];
    }

    #[\Override]
    public function options(string $list, OptionRequest $request): array
    {
        return $list === self::LIST ? array_values(array_map(static fn (ContactGroup $group): SourceOption => new SourceOption($group->getId(), mb_strcut($group->getName(), 0, SourceOption::MAX_LENGTH)), $this->groups->all())) : [];
    }

    #[\Override]
    public function known(string $list, OptionRequest $request): array
    {
        $customer = $this->customer->get();
        $groups = $customer === null ? [] : array_filter($this->groups->all(), fn (ContactGroup $group): bool => $this->members->has($group, $customer->contactId));

        return array_values(array_map(static fn (ContactGroup $group): string => $group->getId(), $groups));
    }

    #[\Override]
    public function pricesIncludeTax(): ?bool
    {
        return null;
    }
}
