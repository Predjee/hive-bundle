<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\Infrastructure\Sulu\Audience;

use Sulu\Bundle\AudienceTargetingBundle\Rule\RuleInterface;
use Sulu\Bundle\AudienceTargetingBundle\Rule\Type\SingleSelect;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Account\Application\Customer\CurrentCustomerInterface;
use Yiggle\Hive\Crm\Application\Groups\ContactGroupsInterface;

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
        private ContactGroupsInterface $groups,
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

        return $customer !== null && $this->groups->has($id, $customer->contactId);
    }

    #[\Override]
    public function getName(): string
    {
        return $this->translator->trans('yiggle_hive.account.rule.group', [], 'admin');
    }

    #[\Override]
    public function getType(): SingleSelect
    {
        return new SingleSelect(self::ALIAS, array_map(static fn (string $id, string $name): array => [
            'id' => $id,
            'name' => $name,
        ], array_keys($this->groups->names()), $this->groups->names()));
    }
}
