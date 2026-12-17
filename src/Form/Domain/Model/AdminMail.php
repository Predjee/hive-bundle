<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Domain\Model;

use Doctrine\ORM\Mapping as ORM;
use Yiggle\Hive\Form\Domain\Mail\AdminMailMode;

/**
 * The mail to the organisation: who gets it, how often, and what it says and carries.
 *
 * @phpstan-type Receiver array{type: string, email: string, name?: string|null, receiverType?: string, conditions?: array<string, mixed>}
 * @internal
 */
#[ORM\Embeddable]
final class AdminMail
{
    /**
     * @param array<int, Receiver>|null $receivers
     */
    private function __construct(
        #[ORM\Column(name: 'receivers', type: 'json', nullable: true)]
        private ?array $receivers,
        #[ORM\Column(name: 'subject', type: 'string', length: 255, nullable: true)]
        private ?string $subject,
        #[ORM\Column(name: 'mail_text_admin', type: 'text', nullable: true)]
        private ?string $text,
        #[ORM\Column(name: 'admin_mail_mode', length: 20, enumType: AdminMailMode::class, options: [
            'default' => 'per_submission',
        ])]
        private AdminMailMode $mode,
        #[ORM\Column(name: 'include_form_copy_in_admin_mail', type: 'boolean', options: [
            'default' => true,
        ])]
        private bool $formCopy,
        #[ORM\Column(name: 'include_receipt_in_admin_mail', type: 'boolean', options: [
            'default' => false,
        ])]
        private bool $receipt,
    ) {
    }

    /**
     * One mail per submission, with a copy of the answers.
     */
    public static function standard(): self
    {
        return new self(null, null, null, AdminMailMode::PerSubmission, true, false);
    }

    /**
     * @return array<int, Receiver>
     */
    public function receivers(): array
    {
        return $this->receivers ?? [];
    }

    public function subject(): ?string
    {
        return $this->subject;
    }

    public function text(): ?string
    {
        return $this->text;
    }

    public function mode(): AdminMailMode
    {
        return $this->mode;
    }

    public function includesFormCopy(): bool
    {
        return $this->formCopy;
    }

    public function includesReceipt(): bool
    {
        return $this->receipt;
    }

    /**
     * @param array<int, Receiver>|null $receivers
     */
    public function withReceivers(?array $receivers): self
    {
        $clone = clone $this;
        $clone->receivers = $receivers;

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

    public function withMode(AdminMailMode $mode): self
    {
        $clone = clone $this;
        $clone->mode = $mode;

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
