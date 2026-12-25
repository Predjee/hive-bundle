<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Admin;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Crm\Application\Merging\MergedContacts;
use Yiggle\Hive\Crm\Domain\Repository\ContactLinkRepositoryInterface;
use Yiggle\Hive\Ordering\Application\Order\OrdersOfSubmissionsInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Shared\Application\Money\MoneyFormatter;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionStatus;

/**
 * Everything a contact sent and bought, for the *Activity* tab of the contact.
 *
 * @internal
 */
final readonly class ContactActivity
{
    public const string ORDERS = 'orders';

    public const string ALL = 'all';

    public function __construct(
        private ContactLinkRepositoryInterface $links,
        private MergedContacts $merged,
        private MoneyFormatter $money,
        private TranslatorInterface $translator,
        private ?OrdersOfSubmissionsInterface $orders = null,
    ) {
    }

    /**
     * @param list<string> $deniedForms
     *
     * @return array{rows: list<array<string, string|null>>, total: int, counts: list<array{key: string, label: string, count: int}>}
     */
    public function page(string $contactId, string $view, array $deniedForms, int $page, int $limit, string $locale): array
    {
        $contactIds = $this->merged->allOf($contactId);
        // Without prices there is nothing to choose from.
        $counts = array_map(fn (string $key): array => [
            'key' => $key,
            'label' => $this->translator->trans('yiggle_hive.crm.activity.view.' . $key, [], 'admin', $locale),
            'count' => $this->links->countOf($contactIds, $key === self::ORDERS, $deniedForms),
        ], $this->orders === null ? [self::ALL] : [self::ALL, self::ORDERS]);
        $submissions = $this->links->submissionsOf($contactIds, $view === self::ORDERS, $deniedForms, $page, $limit);
        $orders = $this->orders?->ordersOf(array_map(static fn (Submission $submission): string => $submission->getUuid(), $submissions)) ?? [];

        return [
            'rows' => array_map(fn (Submission $submission): array => $this->row($submission, $orders[$submission->getUuid()] ?? null, $locale), $submissions),
            'total' => array_column($counts, 'count', 'key')[$view] ?? 0,
            'counts' => $counts,
        ];
    }

    /**
     * @return array<string, string|null>
     */
    private function row(SubmissionInterface $submission, ?OrderInterface $order, string $locale): array
    {
        return [
            'id' => $submission->getUuid(),
            'title' => $submission->getForm()->getTitle(),
            'reference' => $submission->getReference(),
            'sentAt' => $submission->getCreatedAt()->format(\DATE_ATOM),
            'amount' => $order === null ? null : $this->money->format($order->getTotal()->minor, $order->getCurrency(), $locale),
            'orderState' => $order === null || $submission->getStatus() === SubmissionStatus::Cancelled ? null : $order->getState()->value,
            'status' => $submission->getStatus()->value,
        ];
    }
}
