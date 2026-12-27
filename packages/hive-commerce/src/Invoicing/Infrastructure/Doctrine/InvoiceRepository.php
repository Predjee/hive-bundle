<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Yiggle\Hive\Invoicing\Domain\Model\Invoice;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceInterface;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceType;
use Yiggle\Hive\Invoicing\Domain\Repository\InvoiceRepositoryInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderState;

/**
 * @internal
 */
final readonly class InvoiceRepository implements InvoiceRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    #[\Override]
    public function find(string $id): ?InvoiceInterface
    {
        return $this->em->find(Invoice::class, $id);
    }

    #[\Override]
    public function latest(array $deniedForms): ?InvoiceInterface
    {
        $query = $this->em->createQueryBuilder()
            ->select('invoice')
            ->from(Invoice::class, 'invoice')
            ->join('invoice.order', 'o')
            ->join('o.submission', 'submission')
            ->join('submission.form', 'form')
            ->orderBy('invoice.issuedAt', 'DESC')
            ->addOrderBy('invoice.number', 'DESC')
            ->setMaxResults(1);
        if ($deniedForms !== []) {
            $query->andWhere('form.uuid NOT IN (:denied)')->setParameter('denied', $deniedForms);
        }
        $invoice = $query->getQuery()->getOneOrNullResult();

        return $invoice instanceof InvoiceInterface ? $invoice : null;
    }

    #[\Override]
    public function forOrder(OrderInterface $order): array
    {
        return $this->em->getRepository(Invoice::class)->findBy([
            'order' => $order->getId(),
        ], [
            'issuedAt' => 'ASC',
            'number' => 'ASC',
        ]);
    }

    #[\Override]
    public function findByIssueKey(OrderInterface $order, string $issueKey): ?InvoiceInterface
    {
        return $this->em->getRepository(Invoice::class)->findOneBy([
            'order' => $order->getId(),
            'issueKey' => $issueKey,
        ]);
    }

    #[\Override]
    public function forSubmissions(array $submissionUuids): array
    {
        if ($submissionUuids === []) {
            return [];
        }

        $rows = $this->em->createQueryBuilder()
            ->select('invoice', 'IDENTITY(o.submission) AS submissionUuid')
            ->from(Invoice::class, 'invoice')
            ->join('invoice.order', 'o')
            ->where('o.submission IN (:uuids)')
            ->setParameter('uuids', $submissionUuids)
            ->orderBy('invoice.issuedAt', 'ASC')
            ->addOrderBy('invoice.number', 'ASC')
            ->getQuery()
            ->getResult();

        $invoices = [];
        foreach ($rows as $row) {
            $invoices[$row['submissionUuid']][] = $row[0];
        }

        return $invoices;
    }

    #[\Override]
    public function existForForm(string $formUuid): bool
    {
        $found = $this->em->createQueryBuilder()
            ->select('invoice.id')
            ->from(Invoice::class, 'invoice')
            ->join('invoice.order', 'o')
            ->join('o.submission', 'submission')
            ->where('IDENTITY(submission.form) = :form')
            ->setParameter('form', $formUuid)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        return $found !== null;
    }

    #[\Override]
    public function existAskingPaymentForForm(string $formUuid): bool
    {
        $found = $this->ofForm($formUuid)
            ->select('invoice.id')
            ->andWhere('invoice.paymentTerms.amountDueMinor > 0')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        return $found !== null;
    }

    #[\Override]
    public function overdueOfForm(string $formUuid, \DateTimeImmutable $sellerDay): array
    {
        return $this->overdue($this->ofForm($formUuid), $sellerDay);
    }

    #[\Override]
    public function overdueOn(\DateTimeImmutable $sellerDay): array
    {
        $query = $this->em->createQueryBuilder()
            ->from(Invoice::class, 'invoice')
            ->join('invoice.order', 'o');

        return $this->overdue($query, $sellerDay);
    }

    #[\Override]
    public function overdueNotNoticed(\DateTimeImmutable $sellerDay): array
    {
        $query = $this->em->createQueryBuilder()
            ->from(Invoice::class, 'invoice')
            ->join('invoice.order', 'o')
            ->where('invoice.paymentTerms.overdueNoticedAt IS NULL');

        return $this->overdue($query, $sellerDay);
    }

    #[\Override]
    public function save(InvoiceInterface $invoice): void
    {
        $this->em->persist(Invoice::of($invoice));
        $this->em->flush();
    }

    /**
     * @return list<Invoice>
     */
    private function overdue(QueryBuilder $query, \DateTimeImmutable $sellerDay): array
    {
        /** @var list<Invoice> $candidates */
        $candidates = $query
            ->select('invoice')
            ->andWhere('invoice.type = :invoice')
            ->andWhere('invoice.paymentTerms.amountDueMinor > 0')
            ->andWhere('invoice.paymentTerms.dueDate < :day')
            ->andWhere('o.lifecycle.state IN (:open)')
            ->setParameter('invoice', InvoiceType::Invoice->value)
            ->setParameter('day', $sellerDay->format('Y-m-d'))
            ->setParameter('open', [OrderState::Placed->value, OrderState::Paid->value])
            ->orderBy('invoice.paymentTerms.dueDate', 'ASC')
            ->addOrderBy('invoice.number', 'ASC')
            ->getQuery()
            ->getResult();

        return array_values(array_filter($candidates, static fn (Invoice $invoice): bool => $invoice->isOverdueOn($sellerDay)));
    }

    #[\Override]
    public function countPerLayoutVersion(): array
    {
        $rows = $this->em->createQueryBuilder()
            ->select('IDENTITY(invoice.layoutVersion) AS version', 'COUNT(invoice.id) AS invoices')
            ->from(Invoice::class, 'invoice')
            ->groupBy('invoice.layoutVersion')
            ->getQuery()
            ->getArrayResult();

        $counts = [];
        foreach ($rows as $row) {
            $counts[(string) $row['version']] = (int) $row['invoices'];
        }

        return $counts;
    }

    #[\Override]
    public function issueNumbered(string $series, int $year, \Closure $create): InvoiceInterface
    {
        $sequence = new InvoiceNumberSequence($this->em->getConnection());
        $sequence->prepare($series, $year);

        return $this->em->wrapInTransaction(function () use ($sequence, $series, $year, $create): InvoiceInterface {
            $invoice = $create($sequence->next($series, $year));
            $this->em->persist($invoice);
            $this->em->flush();

            return $invoice;
        });
    }

    private function ofForm(string $formUuid): QueryBuilder
    {
        return $this->em->createQueryBuilder()
            ->from(Invoice::class, 'invoice')
            ->join('invoice.order', 'o')
            ->join('o.submission', 'submission')
            ->where('IDENTITY(submission.form) = :form')
            ->setParameter('form', $formUuid);
    }

    #[\Override]
    public function lastSequence(string $series, int $year): int
    {
        return new InvoiceNumberSequence($this->em->getConnection())->last($series, $year);
    }
}
