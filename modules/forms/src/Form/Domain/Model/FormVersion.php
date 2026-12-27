<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Domain\Model;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
use Yiggle\Hive\Form\Domain\Definition\FormDefinition;

/**
 * The questions of a form as visitors got them from one moment on.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_form_versions')]
#[ORM\UniqueConstraint(name: 'uniq_hive_form_versions_number', columns: ['form_uuid', 'number'])]
final class FormVersion
{
    #[ORM\Id]
    #[ORM\Column(name: 'id', type: 'string', length: 36)]
    private string $id;

    /**
     * @var array<string, mixed>
     */
    #[ORM\Column(name: 'definition', type: 'json')]
    private array $definition;

    /**
     * @param \DateTimeImmutable|null $publishedAt null when it was online before versions were kept
     * @param int|null                $publishedBy the user's id
     */
    public function __construct(
        #[ORM\ManyToOne(targetEntity: Form::class)]
        #[ORM\JoinColumn(name: 'form_uuid', referencedColumnName: 'uuid', nullable: false, onDelete: 'CASCADE')]
        private Form $form,
        #[ORM\Column(name: 'number', type: 'integer')]
        private int $number,
        #[ORM\Column(name: 'published_at', type: 'datetime_immutable', nullable: true)]
        private ?\DateTimeImmutable $publishedAt = null,
        #[ORM\Column(name: 'published_by', type: 'integer', nullable: true)]
        private ?int $publishedBy = null,
    ) {
        $this->id = Uuid::v7()->toRfc4122();
        $this->definition = FormDefinition::of($form)->toArray();
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getForm(): Form
    {
        return $this->form;
    }

    public function getNumber(): int
    {
        return $this->number;
    }

    public function getPublishedAt(): ?\DateTimeImmutable
    {
        return $this->publishedAt;
    }

    public function getPublishedBy(): ?int
    {
        return $this->publishedBy;
    }

    public function definition(): FormDefinition
    {
        return FormDefinition::fromArray($this->definition);
    }
}
