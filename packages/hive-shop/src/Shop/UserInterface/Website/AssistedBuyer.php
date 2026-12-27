<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Website;

use Symfony\Component\HttpFoundation\RequestStack;
use Yiggle\Hive\Shop\Application\Checkout\CheckoutFormKind;
use Yiggle\Hive\Shop\Application\Price\AssistedBuyerInterface;
use Yiggle\Hive\Shop\Domain\Repository\ShopFormsInterface;
use Yiggle\Hive\Submission\Application\Assisted\AssistedEntryInterface;

/**
 * Kept in the editor's session beside the order they enter.
 *
 * @internal
 */
final readonly class AssistedBuyer implements AssistedBuyerInterface
{
    private const string GROUP = 'hive_shop_prices_of';

    public function __construct(
        private RequestStack $requests,
        private AssistedEntryInterface $entry,
        private ShopFormsInterface $forms,
    ) {
    }

    #[\Override]
    public function isOrderedFor(): bool
    {
        // Without a session nobody is looked up, so a visitor's first page starts none and can be cached.
        return $this->requests->getMainRequest()?->hasPreviousSession() === true
            && array_any(array_keys($this->forms->online(CheckoutFormKind::KEY)), fn (string|int $formId): bool => $this->entry->editorOf((string) $formId) !== null);
    }

    #[\Override]
    public function group(): ?string
    {
        $group = $this->requests->getMainRequest()?->getSession()->get(self::GROUP);

        return \is_string($group) ? $group : null;
    }

    #[\Override]
    public function choose(?string $groupId): void
    {
        $this->requests->getMainRequest()?->getSession()->set(self::GROUP, $groupId);
    }
}
