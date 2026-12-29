<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Domain\Model;

use Doctrine\ORM\Mapping as ORM;
use Yiggle\Hive\Form\Domain\Model\FormInterface;

/**
 * What a form gives everybody who registers with it, whatever they choose.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_ticket_forms')]
class FormTickets
{
    #[ORM\Column(name: 'question', length: Occasion::MAX_LENGTH, nullable: true)]
    private ?string $question = null;

    #[ORM\ManyToOne(targetEntity: Kind::class)]
    #[ORM\JoinColumn(name: 'kind_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
    private ?Kind $kind = null;

    public function __construct(
        #[ORM\Id]
        #[ORM\OneToOne(targetEntity: FormInterface::class)]
        #[ORM\JoinColumn(name: 'form_uuid', referencedColumnName: 'uuid', nullable: false, onDelete: 'CASCADE')]
        private FormInterface $form,
        #[ORM\ManyToOne(targetEntity: Occasion::class)]
        #[ORM\JoinColumn(name: 'occasion_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
        private Occasion $occasion,
    ) {
    }

    public function getForm(): FormInterface
    {
        return $this->form;
    }

    public function getOccasion(): Occasion
    {
        return $this->occasion;
    }

    /**
     * Null when the whole registration is one ticket.
     */
    public function getQuestion(): ?string
    {
        return $this->question;
    }

    /**
     * What somebody gets who chose no kind; null when the form asks for it.
     */
    public function getKind(): ?Kind
    {
        return $this->kind;
    }

    public function giveOnePer(?string $question): void
    {
        $this->question = $question;
    }

    public function give(Occasion $occasion, ?Kind $kind): void
    {
        $this->occasion = $occasion;
        $this->kind = $kind;
    }
}
