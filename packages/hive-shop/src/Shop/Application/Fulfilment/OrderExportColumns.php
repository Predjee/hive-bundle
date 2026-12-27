<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Fulfilment;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Ordering\Application\Order\OrdersOfSubmissionsInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineInterface;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Shared\Domain\Joined;
use Yiggle\Hive\Shop\Application\Form\ProductForms;
use Yiggle\Hive\Shop\Domain\Model\Fulfilment;
use Yiggle\Hive\Shop\Domain\Repository\FulfilmentRepositoryInterface;
use Yiggle\Hive\Submission\Application\Export\SubmissionExportColumnsInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * What was ordered and where it is, in the export of a form that sells products.
 *
 * @internal
 */
final readonly class OrderExportColumns implements SubmissionExportColumnsInterface
{
    private const array COLUMNS = ['products', 'delivery', 'delivery_state', 'delivery_changed'];

    private const string LABEL = 'yiggle_hive.shop.export.';

    public function __construct(
        private OrdersOfSubmissionsInterface $orders,
        private FulfilmentRepositoryInterface $fulfilments,
        private TranslatorInterface $translator,
        private SiteClock $clock,
    ) {
    }

    #[\Override]
    public function headers(FormInterface $form): array
    {
        return ProductForms::sells($form) ? array_map(fn (string $column): string => $this->trans($column), self::COLUMNS) : [];
    }

    #[\Override]
    public function cells(FormInterface $form, array $submissions): array
    {
        $headers = $this->headers($form);
        if ($submissions === [] || $headers === []) {
            return [];
        }
        $uuids = array_map(static fn (SubmissionInterface $submission): string => $submission->getUuid(), $submissions);
        $orders = $this->orders->ordersOf($uuids);
        $fulfilments = $this->fulfilments->ofSubmissions($uuids);

        return array_combine($uuids, array_map(fn (string $uuid): array => array_combine($headers, $this->row($orders[$uuid] ?? null, $fulfilments[$uuid] ?? null)), $uuids));
    }

    /**
     * @return array{string, string, string, string}
     */
    private function row(?OrderInterface $order, ?Fulfilment $fulfilment): array
    {
        $changedAt = $fulfilment?->getChangedAt();
        $products = array_filter([...$order?->getLines() ?? []], static fn (OrderLineInterface $line): bool => $line->getItemReference() !== null);

        return [
            implode('; ', array_map(static fn (OrderLineInterface $line): string => $line->getQuantity() . ' × ' . Joined::with(' ', [$line->getLabel(), $line->getDescription()]), $products)),
            $fulfilment?->getMethod() ?? '',
            $fulfilment === null ? '' : $this->trans('state.' . $fulfilment->getWay()->value . '_' . $fulfilment->getState()->value),
            $changedAt === null ? '' : $this->clock->dayOf($changedAt)->format('Y-m-d'),
        ];
    }

    private function trans(string $key): string
    {
        return $this->translator->trans(self::LABEL . $key, [], 'yiggle_hive');
    }
}
