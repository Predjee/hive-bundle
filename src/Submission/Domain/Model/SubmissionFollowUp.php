<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Domain\Model;

use Doctrine\ORM\Mapping as ORM;

/**
 * How the editors follow a submission up: since when it is handled, and their own note.
 *
 * @internal
 */
#[ORM\Embeddable]
final class SubmissionFollowUp
{
    public function __construct(
        #[ORM\Column(name: 'handled_at', type: 'datetime_immutable', nullable: true)]
        private ?\DateTimeImmutable $handledAt = null,
        #[ORM\Column(name: 'internal_note', type: 'text', nullable: true)]
        private ?string $note = null,
    ) {
    }

    public function handledAt(): ?\DateTimeImmutable
    {
        return $this->handledAt;
    }

    public function note(): ?string
    {
        return $this->note;
    }

    /**
     * Handled once; marking it again keeps the first moment.
     */
    public function handled(\DateTimeImmutable $at): self
    {
        return new self($this->handledAt ?? $at, $this->note);
    }

    public function unhandled(): self
    {
        return new self(null, $this->note);
    }

    public function withNote(?string $note): self
    {
        return new self($this->handledAt, $note === '' ? null : $note);
    }
}
