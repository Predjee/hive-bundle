<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Infrastructure\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Invoicing\Domain\Model\FormInvoiceSettings;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceMode;
use Yiggle\Hive\Invoicing\Domain\Model\ReminderSchedule;
use Yiggle\Hive\Invoicing\Domain\Repository\FormInvoiceSettingsRepositoryInterface;

/**
 * @internal
 *
 * @extends ServiceEntityRepository<FormInvoiceSettings>
 */
final class FormInvoiceSettingsRepository extends ServiceEntityRepository implements FormInvoiceSettingsRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, FormInvoiceSettings::class);
    }

    #[\Override]
    public function modeOf(FormInterface $form): InvoiceMode
    {
        return $this->entry($form)?->getMode() ?? InvoiceMode::Off;
    }

    #[\Override]
    public function paymentTermOf(FormInterface $form): ?int
    {
        return $this->entry($form)?->getPaymentTermDays();
    }

    #[\Override]
    public function save(FormInterface $form, InvoiceMode $mode, ?int $paymentTermDays): void
    {
        $entry = $this->entry($form);
        if ($entry === null) {
            $this->getEntityManager()->persist(new FormInvoiceSettings(Form::of($form), $mode, $paymentTermDays));

            return;
        }

        $entry->changeMode($mode);
        $entry->changePaymentTerm($paymentTermDays);
    }

    #[\Override]
    public function remindersOf(FormInterface $form): ReminderSchedule
    {
        return $this->entry($form)?->getReminders() ?? ReminderSchedule::none();
    }

    #[\Override]
    public function saveReminders(FormInterface $form, ReminderSchedule $reminders): void
    {
        $entry = $this->entry($form);
        if ($entry === null) {
            if ($reminders->isEmpty()) {
                return;
            }
            $entry = new FormInvoiceSettings(Form::of($form));
            $this->getEntityManager()->persist($entry);
        }

        $entry->changeReminders($reminders);
    }

    #[\Override]
    public function anySendsInvoices(): bool
    {
        return $this->createQueryBuilder('entry')
            ->select('1')
            ->where('entry.mode != :off')
            ->setParameter('off', InvoiceMode::Off)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult() !== null;
    }

    #[\Override]
    public function anyInvoicesOnPlacement(): bool
    {
        return $this->createQueryBuilder('entry')
            ->select('1')
            ->where('entry.mode = :placement')
            ->setParameter('placement', InvoiceMode::OnPlacement)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult() !== null;
    }

    private function entry(FormInterface $form): ?FormInvoiceSettings
    {
        foreach ($this->getEntityManager()->getUnitOfWork()->getScheduledEntityInsertions() as $entity) {
            if ($entity instanceof FormInvoiceSettings && $entity->getForm() === $form) {
                return $entity;
            }
        }

        return $this->find([
            'form' => $form->getUuid(),
        ]);
    }
}
