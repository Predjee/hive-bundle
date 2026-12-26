<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\Infrastructure\Sulu\Audience;

use Sulu\Bundle\AudienceTargetingBundle\Rule\RuleInterface;
use Sulu\Bundle\AudienceTargetingBundle\Rule\Type\SingleSelect;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Account\Application\Customer\CurrentCustomerInterface;
use Yiggle\Hive\Crm\Application\Groups\GroupMembers;
use Yiggle\Hive\Crm\Domain\Model\ContactGroup;
use Yiggle\Hive\Crm\Domain\Repository\ContactGroupRepositoryInterface;

/**
 * For a target group of Sulu: whether the visitor is in a group of contacts, such as who bought a product.
 *
 * @internal
 */
final readonly class ContactGroupRule implements RuleInterface
{
    public const string ALIAS = 'hive_contact_group';

    public function __construct(
        private CurrentCustomerInterface $customer,
        private ContactGroupRepositoryInterface $groups,
        private GroupMembers $members,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * @param array<string, mixed> $options
     */
    #[\Override]
    public function evaluate(array $options): bool
    {
        $id = $options[self::ALIAS] ?? null;
        $customer = \is_string($id) ? $this->customer->get() : null;
        $group = $customer === null ? null : $this->groups->get($id);

        return $customer !== null && $group !== null && $this->members->has($group, $customer->contactId);
    }

    #[\Override]
    public function getName(): string
    {
        return $this->translator->trans('yiggle_hive.account.rule.group', [], 'admin');
    }

    #[\Override]
    public function getType(): SingleSelect
    {
        return new SingleSelect(self::ALIAS, array_map(static fn (ContactGroup $group): array => [
            'id' => $group->getId(),
            'name' => $group->getName(),
        ], $this->groups->all()));
    }
}
