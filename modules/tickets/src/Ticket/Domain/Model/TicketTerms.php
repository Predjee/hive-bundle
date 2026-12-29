<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Domain\Model;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Ticket\Domain\Admission;
use Yiggle\Hive\Ticket\Domain\EntryRule;

/**
 * What the tickets of a form are for. A form without them makes no tickets.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_ticket_terms')]
class TicketTerms
{
    #[ORM\Column(name: 'question', length: 190, nullable: true)]
    private ?string $question = null;

    #[ORM\Column(name: 'entry_rule', length: 10, enumType: EntryRule::class)]
    private EntryRule $rule = EntryRule::Once;

    #[ORM\Column(name: 'valid_from', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $validFrom = null;

    #[ORM\Column(name: 'valid_until', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $validUntil = null;

    #[ORM\Column(name: 'goal', type: Types::SMALLINT, nullable: true)]
    private ?int $goal = null;

    public function __construct(
        #[ORM\Id]
        #[ORM\OneToOne(targetEntity: FormInterface::class)]
        #[ORM\JoinColumn(name: 'form_uuid', referencedColumnName: 'uuid', nullable: false, onDelete: 'CASCADE')]
        private FormInterface $form,
    ) {
    }

    public function getForm(): FormInterface
    {
        return $this->form;
    }

    /**
     * Null when the whole registration is one ticket.
     */
    public function getQuestion(): ?string
    {
        return $this->question;
    }

    public function getRule(): EntryRule
    {
        return $this->rule;
    }

    public function getValidFrom(): ?\DateTimeImmutable
    {
        return $this->validFrom;
    }

    public function getValidUntil(): ?\DateTimeImmutable
    {
        return $this->validUntil;
    }

    /**
     * On how many days somebody has to come to have done all of it.
     */
    public function getGoal(): ?int
    {
        return $this->rule === EntryRule::Daily ? $this->goal : null;
    }

    public function giveOnePer(?string $question): void
    {
        $this->question = $question;
    }

    public function letIn(EntryRule $rule, ?int $goal): void
    {
        $this->rule = $rule;
        $this->goal = $goal !== null && $goal > 1 ? $goal : null;
    }

    public function areValid(?\DateTimeImmutable $from, ?\DateTimeImmutable $until): void
    {
        if ($from !== null && $until !== null && $from >= $until) {
            throw new \InvalidArgumentException('Tickets end after they start.');
        }
        $this->validFrom = $from;
        $this->validUntil = $until;
    }

    public function admissionAt(\DateTimeImmutable $at): Admission
    {
        return match (true) {
            $this->validFrom !== null && $at < $this->validFrom => Admission::TooEarly,
            $this->validUntil !== null && $at > $this->validUntil => Admission::TooLate,
            default => Admission::Welcome,
        };
    }
}
