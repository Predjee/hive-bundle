<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\Application\Section;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Account\Application\Customer\Customer;
use Yiggle\Hive\Shop\Application\Wish\WishListsInterface;

/**
 * What somebody keeps on their wish list; left out while that is nothing.
 *
 * @internal
 */
final readonly class WishListSection implements AccountPageInterface
{
    private const string LIST = '@YiggleHive/account/_wishes.html.twig';

    private const int ON_FIRST_PAGE = 4;

    public function __construct(
        private TranslatorInterface $translator,
        private ?WishListsInterface $wishes = null,
    ) {
    }

    #[\Override]
    public function key(): string
    {
        return 'account.wishes';
    }

    #[\Override]
    public function position(): int
    {
        return 150;
    }

    #[\Override]
    public function slug(): string
    {
        return 'wishes';
    }

    #[\Override]
    public function title(string $locale): string
    {
        return $this->translator->trans('yiggle_hive.account.wishes.title', [], 'yiggle_hive', $locale);
    }

    #[\Override]
    public function template(): string
    {
        return self::LIST;
    }

    #[\Override]
    public function view(Customer $customer, string $locale): ?array
    {
        $wishes = $this->of($customer, $locale);

        return $wishes === [] ? null : [
            'list' => WishListsInterface::TEMPLATE,
            'wishes' => \array_slice($wishes, 0, self::ON_FIRST_PAGE),
            'hasMore' => \count($wishes) > self::ON_FIRST_PAGE,
        ];
    }

    #[\Override]
    public function page(Customer $customer, string $locale, ?string $item): ?AccountPage
    {
        return $this->wishes === null || $item !== null ? null : new AccountPage(self::LIST, [
            'list' => WishListsInterface::TEMPLATE,
            'wishes' => $this->of($customer, $locale),
            'hasMore' => false,
        ]);
    }

    /**
     * @return list<object>
     */
    private function of(Customer $customer, string $locale): array
    {
        return $this->wishes?->ofBuyer(array_values(array_unique([$customer->contactId, ...$customer->contactIds])), $locale) ?? [];
    }
}
