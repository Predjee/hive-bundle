<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\Application\Customer;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Crm\Application\Groups\ContactGroupsInterface;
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
        private ContactGroupsInterface $groups,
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
        return $list === self::LIST ? array_map(static fn (string $id, string $name): SourceOption => new SourceOption($id, mb_strcut($name, 0, SourceOption::MAX_LENGTH)), array_keys($this->groups->names()), $this->groups->names()) : [];
    }

    #[\Override]
    public function known(string $list, OptionRequest $request): array
    {
        $customer = $this->customer->get();

        return $customer === null ? [] : array_values(array_filter(array_keys($this->groups->names()), fn (string $id): bool => $this->groups->has($id, $customer->contactId)));
    }

    #[\Override]
    public function pricesIncludeTax(): ?bool
    {
        return null;
    }
}
