<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Domain\Model;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
use Yiggle\Hive\Form\Domain\Definition\FormDefinition;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\FormInterface;

/**
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_submission')]
#[ORM\UniqueConstraint(name: 'hive_submission_reference', columns: ['reference'])]
final class Submission implements SubmissionInterface
{
    use EnteredForSomebody;

    #[ORM\Id]
    #[ORM\Column(name: 'uuid', type: 'string', length: 36)]
    private string $uuid;

    #[ORM\Column(name: 'reference', type: 'string', length: SubmissionReference::LENGTH)]
    private string $reference;

    #[ORM\Embedded(class: SubmissionAnswers::class, columnPrefix: false)]
    private SubmissionAnswers $answers;

    #[ORM\ManyToOne(targetEntity: FormDefinitionRecord::class)]
    #[ORM\JoinColumn(name: 'definition_hash', referencedColumnName: 'hash', nullable: true, onDelete: 'RESTRICT')]
    private ?FormDefinitionRecord $definition = null;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Embedded(class: SubmissionProgress::class, columnPrefix: false)]
    private SubmissionProgress $progress;

    #[ORM\Embedded(class: SubmissionPrice::class, columnPrefix: false)]
    private SubmissionPrice $price;

    #[ORM\Column(name: 'return_url', type: 'string', length: 2048, nullable: true)]
    private ?string $returnUrl = null;

    #[ORM\Embedded(class: SubmissionFollowUp::class, columnPrefix: false)]
    private SubmissionFollowUp $followUp;

    public function __construct(
        #[ORM\ManyToOne(targetEntity: Form::class)]
        #[ORM\JoinColumn(name: 'form_uuid', referencedColumnName: 'uuid', nullable: false, onDelete: 'CASCADE')]
        private Form $form,
        ?string $uuid = null
    ) {
        $this->uuid = $uuid ?: Uuid::v7()->toRfc4122();
        $this->reference = SubmissionReference::generate()->value;
        $this->answers = SubmissionAnswers::none($this->reference);
        $this->price = new SubmissionPrice();
        $this->followUp = new SubmissionFollowUp();
        $this->createdAt = new \DateTimeImmutable();
        $this->progress = new SubmissionProgress();
    }

    /**
     * Only the bundle implements the interface.
     */
    public static function of(SubmissionInterface $submission): self
    {
        return $submission instanceof self ? $submission : throw new \LogicException(\sprintf('Expected a %s, got %s.', self::class, $submission::class));
    }

    public function getUuid(): string
    {
        return $this->uuid;
    }

    public function getReference(): string
    {
        return $this->reference;
    }

    public function getForm(): FormInterface
    {
        return $this->form;
    }

    /**
     * @return array<string, mixed>
     */
    public function getData(): array
    {
        return $this->answers->data();
    }

    /**
     * They no longer change once the submission is final, unless an editor corrects a mistyped one.
     *
     * @param array<string, mixed> $data
     */
    public function recordAnswers(array $data, SearchText $searchText, AnswerKeys $answerKeys, bool $correction = false): void
    {
        $correction || $this->progress->assertOpen();
        $this->answers = SubmissionAnswers::recorded($this->reference, $data, $searchText, $answerKeys);
    }

    /**
     * Kept when the form changes later.
     */
    public function answeredAgainst(FormDefinitionRecord $definition): void
    {
        $this->progress->assertOpen();
        if ($definition->getFormUuid() !== $this->form->getUuid()) {
            throw new \DomainException('A submission is answered against a definition of its own form.');
        }

        $this->definition = $definition;
    }

    public function getDefinition(): FormDefinition
    {
        return $this->definition?->definition() ?? FormDefinition::of($this->form);
    }

    public function isDefinitionReconstructed(): bool
    {
        return $this->definition?->isReconstructed() ?? false;
    }

    /**
     * For readers that walk a form; its settings are those of the live form.
     */
    public function answeredForm(?FormInterface $live = null): FormInterface
    {
        $live ??= $this->form;

        return $this->definition?->definition()->asForm($live) ?? $live;
    }

    public function getSearchText(): string
    {
        return $this->answers->searchText();
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getStatus(): SubmissionStatus
    {
        return $this->progress->status();
    }

    public function awaitPayment(): void
    {
        $this->progress = $this->progress->awaitingPayment();
    }

    public function complete(): void
    {
        $this->progress = $this->progress->completed(new \DateTimeImmutable());
    }

    /**
     * The record and its answers stay.
     */
    public function cancel(): void
    {
        $this->progress = $this->progress->cancelled();
    }

    public function getCompletedAt(): ?\DateTimeImmutable
    {
        return $this->progress->completedAt();
    }

    public function getTotalAmountMinor(): ?int
    {
        return $this->price->totalMinor();
    }

    /**
     * In minor units of the currency.
     */
    public function price(int $totalAmountMinor, string $currency): void
    {
        $this->progress->assertOpen();
        $this->price = SubmissionPrice::of($totalAmountMinor, $currency);
    }

    public function getCurrency(): string
    {
        return $this->price->currency();
    }

    public function getTotalAmount(): ?string
    {
        return $this->price->totalAsDecimal();
    }

    public function getReturnUrl(): ?string
    {
        return $this->returnUrl;
    }

    public function returnTo(?string $returnUrl): void
    {
        $this->progress->assertOpen();
        $this->returnUrl = $returnUrl === '' ? null : $returnUrl;
    }

    public function getHoldStartedAt(): ?\DateTimeImmutable
    {
        return $this->progress->holdStartedAt();
    }

    public function startHold(\DateTimeImmutable $at): void
    {
        $this->progress = $this->progress->holdStarted($at);
    }

    public function getHandledAt(): ?\DateTimeImmutable
    {
        return $this->followUp->handledAt();
    }

    public function markHandled(\DateTimeImmutable $at): void
    {
        $this->assertFollowedUp();
        $this->followUp = $this->followUp->handled($at);
    }

    public function markUnhandled(): void
    {
        $this->assertFollowedUp();
        $this->followUp = $this->followUp->unhandled();
    }

    public function getInternalNote(): ?string
    {
        return $this->followUp->note();
    }

    public function writeNote(?string $note): void
    {
        $this->followUp = $this->followUp->withNote($note);
    }

    /**
     * The record of the submission stays.
     */
    public function anonymize(): void
    {
        $this->answers = SubmissionAnswers::none($this->reference);
        $this->returnUrl = null;
        $this->followUp = $this->followUp->withNote(null);
    }

    private function assertFollowedUp(): void
    {
        $this->form->getSubmissionSettings()->followsUp() || throw FollowUpIsOff::onForm();
    }
}
