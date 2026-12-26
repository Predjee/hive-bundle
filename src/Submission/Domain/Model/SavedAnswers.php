<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Domain\Model;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Yiggle\Hive\Form\Domain\Model\FormInterface;

/**
 * What a visitor filled in so far, sealed with the key in the link they were mailed: without it nobody can read this, or tell whose it is.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_saved_answers')]
#[ORM\Index(name: 'hive_saved_answers_expires', columns: ['expires_at'])]
final class SavedAnswers
{
    public function __construct(
        #[ORM\Id]
        #[ORM\Column(name: 'hash', length: 64)]
        private string $hash,
        #[ORM\ManyToOne(targetEntity: FormInterface::class)]
        #[ORM\JoinColumn(name: 'form_uuid', referencedColumnName: 'uuid', nullable: false, onDelete: 'CASCADE')]
        private FormInterface $form,
        #[ORM\Column(name: 'sealed', type: Types::TEXT)]
        private string $sealed,
        #[ORM\Column(name: 'expires_at', type: Types::DATETIME_IMMUTABLE)]
        private \DateTimeImmutable $expiresAt,
    ) {
    }

    public function getHash(): string
    {
        return $this->hash;
    }

    public function getSealed(): string
    {
        return $this->sealed;
    }

    public function isOf(FormInterface $form): bool
    {
        return $this->form->getUuid() === $form->getUuid();
    }

    public function isOpen(\DateTimeImmutable $now): bool
    {
        return $this->expiresAt > $now;
    }
}
