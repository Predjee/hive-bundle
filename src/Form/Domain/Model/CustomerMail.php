<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Domain\Model;

use Doctrine\ORM\Mapping as ORM;

/**
 * The confirmation to the person who filled in the form: the field with their address, what it says and carries.
 *
 * @phpstan-type TextBlock array{text: string, conditions?: array<string, mixed>}
 * @internal
 */
#[ORM\Embeddable]
final class CustomerMail
{
    /**
     * @param list<TextBlock>|null $textBlocks
     */
    private function __construct(
        #[ORM\Column(name: 'customer_email_to_field', type: 'string', length: 255, nullable: true)]
        private ?string $toField,
        #[ORM\Column(name: 'customer_subject', type: 'string', length: 255, nullable: true)]
        private ?string $subject,
        #[ORM\Column(name: 'mail_text_customer', type: 'text', nullable: true)]
        private ?string $text,
        #[ORM\Column(name: 'customer_text_blocks', type: 'json', nullable: true)]
        private ?array $textBlocks,
        #[ORM\Column(name: 'disable_customer_mails', type: 'boolean')]
        private bool $disabled,
        #[ORM\Column(name: 'include_form_copy_in_customer_mail', type: 'boolean')]
        private bool $formCopy,
        #[ORM\Column(name: 'include_receipt_in_customer_mail', type: 'boolean', options: [
            'default' => false,
        ])]
        private bool $receipt,
    ) {
    }

    /**
     * Sent, without a copy of the answers.
     */
    public static function standard(): self
    {
        return new self(null, null, null, null, false, false, false);
    }

    public function toField(): ?string
    {
        return $this->toField;
    }

    public function subject(): ?string
    {
        return $this->subject;
    }

    public function text(): ?string
    {
        return $this->text;
    }

    /**
     * @return list<TextBlock>
     */
    public function textBlocks(): array
    {
        return $this->textBlocks ?? [];
    }

    public function isDisabled(): bool
    {
        return $this->disabled;
    }

    public function includesFormCopy(): bool
    {
        return $this->formCopy;
    }

    public function includesReceipt(): bool
    {
        return $this->receipt;
    }

    public function withToField(?string $toField): self
    {
        $clone = clone $this;
        $clone->toField = $toField;

        return $clone;
    }

    public function withSubject(?string $subject): self
    {
        $clone = clone $this;
        $clone->subject = $subject;

        return $clone;
    }

    public function withText(?string $text): self
    {
        $clone = clone $this;
        $clone->text = $text;

        return $clone;
    }

    /**
     * @param list<TextBlock> $textBlocks
     */
    public function withTextBlocks(array $textBlocks): self
    {
        $clone = clone $this;
        $clone->textBlocks = $textBlocks === [] ? null : $textBlocks;

        return $clone;
    }

    public function withDisabled(bool $disabled): self
    {
        $clone = clone $this;
        $clone->disabled = $disabled;

        return $clone;
    }

    public function withFormCopy(bool $include): self
    {
        $clone = clone $this;
        $clone->formCopy = $include;

        return $clone;
    }

    public function withReceipt(bool $include): self
    {
        $clone = clone $this;
        $clone->receipt = $include;

        return $clone;
    }
}
