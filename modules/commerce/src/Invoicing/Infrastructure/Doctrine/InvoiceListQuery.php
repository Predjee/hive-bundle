<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Yiggle\Hive\Invoicing\Application\Admin\InvoiceList\InvoiceListCriteria;
use Yiggle\Hive\Invoicing\Application\Admin\InvoiceList\InvoiceListQueryInterface;
use Yiggle\Hive\Invoicing\Application\Admin\InvoiceList\InvoiceListStatus;
use Yiggle\Hive\Invoicing\Domain\Model\Invoice;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceType;
use Yiggle\Hive\Ordering\Domain\Model\OrderState;

/**
 * @internal
 */
final readonly class InvoiceListQuery implements InvoiceListQueryInterface
{
    private const string CREDITED = 'invoice.type = :invoiceType AND invoice.number IN (SELECT credit.creditedInvoiceNumber FROM '
        . Invoice::class . ' credit WHERE credit.type = :creditNoteType)';

    private const string NOT_CREDITED = 'NOT (' . self::CREDITED . ')';

    private const string PAID = 'invoice.type = :invoiceType AND ' . self::NOT_CREDITED;

    private const string PAID_EXCEPT = self::PAID . ' AND invoice.id NOT IN (:paidIds)';

    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    #[\Override]
    public function openCandidates(InvoiceListCriteria $criteria): array
    {
        /** @var list<Invoice> */
        return $this->filtered($criteria)
            ->select('invoice')
            ->andWhere('invoice.type = :invoiceType')
            ->andWhere(self::NOT_CREDITED)
            ->andWhere('invoice.paymentTerms.amountDueMinor > 0')
            ->andWhere('o.lifecycle.state IN (:counting)')
            ->andWhere('o.lifecycle.paidByPaymentId IS NULL')
            ->setParameter('invoiceType', InvoiceType::Invoice->value)
            ->setParameter('creditNoteType', InvoiceType::CreditNote->value)
            ->setParameter('counting', [OrderState::Placed->value, OrderState::Paid->value])
            ->getQuery()
            ->getResult();
    }

    #[\Override]
    public function page(InvoiceListCriteria $criteria, array $openIds, array $overdueIds, int $page, int $limit): array
    {
        /** @var list<array{0: Invoice, formTitle: string|null}> $rows */
        $rows = $this->withStatuses($this->filtered($criteria), $criteria->statuses, $openIds, $overdueIds)
            ->select('invoice', 'form.title AS formTitle')
            ->orderBy('invoice.issuedAt', 'DESC')
            ->addOrderBy('invoice.number', 'DESC')
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
        $credited = $this->creditedAmong(array_map(static fn (array $row): string => $row[0]->getNumber(), $rows));

        return [
            'rows' => array_map(static fn (array $row): array => [
                'invoice' => $row[0],
                'form' => $row['formTitle'] ?? '',
                'credited' => $credited[$row[0]->getNumber()] ?? 0,
            ], $rows),
            'total' => $this->count($criteria, $openIds, $overdueIds),
        ];
    }

    #[\Override]
    public function count(InvoiceListCriteria $criteria, array $openIds, array $overdueIds): int
    {
        return (int) $this->withStatuses($this->filtered($criteria), $criteria->statuses, $openIds, $overdueIds)
            ->select('COUNT(invoice.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    #[\Override]
    public function forms(array $deniedForms): array
    {
        $query = $this->em->createQueryBuilder()
            ->select('DISTINCT form.uuid AS id', 'form.title AS title')
            ->from(Invoice::class, 'invoice')
            ->join('invoice.order', 'o')
            ->join('o.submission', 'submission')
            ->join('submission.form', 'form')
            ->orderBy('form.title', 'ASC');
        if ($deniedForms !== []) {
            $query->andWhere('form.uuid NOT IN (:denied)')->setParameter('denied', $deniedForms);
        }

        /** @var list<array{id: string, title: string}> */
        return $query->getQuery()->getArrayResult();
    }

    private function filtered(InvoiceListCriteria $criteria): QueryBuilder
    {
        $query = $this->em->createQueryBuilder()
            ->from(Invoice::class, 'invoice')
            ->leftJoin('invoice.order', 'o')
            ->leftJoin('o.submission', 'submission')
            ->leftJoin('submission.form', 'form');
        if ($criteria->kinds !== []) {
            $query->andWhere('invoice.type IN (:kinds)')->setParameter('kinds', array_map(static fn (InvoiceType $kind): string => $kind->value, $criteria->kinds));
        }
        if ($criteria->forms !== []) {
            $query->andWhere('form.uuid IN (:forms)')->setParameter('forms', $criteria->forms);
        }
        if ($criteria->deniedForms !== []) {
            $query->andWhere('form.uuid IS NULL OR form.uuid NOT IN (:denied)')->setParameter('denied', $criteria->deniedForms);
        }
        if ($criteria->issued->from !== null) {
            $query->andWhere('invoice.issuedAt >= :from')->setParameter('from', $criteria->issued->from);
        }
        if ($criteria->issued->until !== null) {
            $query->andWhere('invoice.issuedAt < :until')->setParameter('until', $criteria->issued->until);
        }
        if ($criteria->search !== null) {
            $query->andWhere('LOWER(invoice.number) LIKE :search OR LOWER(invoice.parties.customer) LIKE :search')
                ->setParameter('search', '%' . addcslashes(mb_strtolower($criteria->search), '%_\\') . '%');
        }

        return $query;
    }

    /**
     * @param list<InvoiceListStatus> $statuses
     * @param list<string>            $openIds
     * @param list<string>            $overdueIds
     */
    private function withStatuses(QueryBuilder $query, array $statuses, array $openIds, array $overdueIds): QueryBuilder
    {
        if ($statuses === []) {
            return $query;
        }

        $ids = [
            InvoiceListStatus::Open->value => $openIds,
            InvoiceListStatus::Overdue->value => $overdueIds,
            InvoiceListStatus::Paid->value => [...$openIds, ...$overdueIds],
        ];
        $conditions = [];
        foreach ($statuses as $status) {
            $own = $ids[$status->value] ?? [];
            if ($own !== []) {
                $query->setParameter($status->value . 'Ids', $own);
            }
            $conditions[] = self::condition($status, $own !== []);
        }
        if (array_any($statuses, static fn (InvoiceListStatus $status): bool => $status === InvoiceListStatus::Credited || $status === InvoiceListStatus::Paid)) {
            $query->setParameter('invoiceType', InvoiceType::Invoice->value);
            $query->setParameter('creditNoteType', InvoiceType::CreditNote->value);
        }

        return $query->andWhere($query->expr()->orX(...$conditions));
    }

    private static function condition(InvoiceListStatus $status, bool $hasIds): string
    {
        return match ($status) {
            InvoiceListStatus::Credited, InvoiceListStatus::PartlyCredited => self::CREDITED,
            InvoiceListStatus::Open => $hasIds ? 'invoice.id IN (:openIds)' : '1 = 0',
            InvoiceListStatus::Overdue => $hasIds ? 'invoice.id IN (:overdueIds)' : '1 = 0',
            InvoiceListStatus::Paid => $hasIds ? self::PAID_EXCEPT : self::PAID,
        };
    }

    /**
     * @param list<string> $numbers
     *
     * @return array<string, int> how much was credited, by the number of the invoice
     */
    private function creditedAmong(array $numbers): array
    {
        if ($numbers === []) {
            return [];
        }

        /** @var list<Invoice> $notes */
        $notes = $this->em->createQueryBuilder()
            ->select('credit')
            ->from(Invoice::class, 'credit')
            ->where('credit.type = :creditNoteType')
            ->andWhere('credit.creditedInvoiceNumber IN (:numbers)')
            ->setParameter('creditNoteType', InvoiceType::CreditNote->value)
            ->setParameter('numbers', $numbers)
            ->getQuery()
            ->getResult();
        $credited = [];
        foreach ($notes as $note) {
            $credited[(string) $note->getCreditedInvoiceNumber()] = ($credited[(string) $note->getCreditedInvoiceNumber()] ?? 0) + abs($note->getTotalMinor());
        }

        return $credited;
    }
}
