<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Domain\Model;

use Doctrine\ORM\Mapping as ORM;
use Yiggle\Hive\Form\Domain\Mail\LifecycleMailTypeInterface;
use Yiggle\Hive\Form\Domain\Mail\MailBranding;
use Yiggle\Hive\Form\Domain\Mail\StatusMail;

/**
 * The sender, the admin and customer mail, the mails at later steps of a submission and their look.
 *
 * @internal
 */
#[ORM\Embeddable]
final class MailSettings
{
    #[ORM\Column(name: 'from_email', type: 'string', length: 255, nullable: true)]
    private ?string $fromEmail = null;

    #[ORM\Column(name: 'from_name', type: 'string', length: 255, nullable: true)]
    private ?string $fromName = null;

    #[ORM\Embedded(class: AdminMail::class, columnPrefix: false)]
    private AdminMail $adminMail;

    #[ORM\Embedded(class: CustomerMail::class, columnPrefix: false)]
    private CustomerMail $customerMail;

    /**
     * @var array<string, array<string, mixed>>|null
     */
    #[ORM\Column(name: 'status_mails', type: 'json', nullable: true)]
    private ?array $statusMails = null;

    /**
     * @var array<string, mixed>|null
     */
    #[ORM\Column(name: 'mail_branding', type: 'json', nullable: true)]
    private ?array $mailBranding = null;

    public function __construct()
    {
        $this->adminMail = AdminMail::standard();
        $this->customerMail = CustomerMail::standard();
    }

    public function getFromEmail(): ?string
    {
        return $this->fromEmail;
    }

    public function getFromName(): ?string
    {
        return $this->fromName;
    }

    public function adminMail(): AdminMail
    {
        return $this->adminMail;
    }

    public function customerMail(): CustomerMail
    {
        return $this->customerMail;
    }

    public function getStatusMail(LifecycleMailTypeInterface $type): StatusMail
    {
        return StatusMail::fromArray($this->statusMails[$type->key()] ?? []);
    }

    public function getMailBranding(): MailBranding
    {
        return MailBranding::fromArray($this->mailBranding ?? []);
    }

    /**
     * Stored lower-cased and trimmed.
     */
    public function withFromEmail(?string $fromEmail): self
    {
        $clone = clone $this;
        $clone->fromEmail = $fromEmail !== null ? strtolower(trim($fromEmail)) : null;

        return $clone;
    }

    public function withFromName(?string $fromName): self
    {
        $clone = clone $this;
        $clone->fromName = $fromName;

        return $clone;
    }

    public function withAdminMail(AdminMail $adminMail): self
    {
        $clone = clone $this;
        $clone->adminMail = $adminMail;

        return $clone;
    }

    public function withCustomerMail(CustomerMail $customerMail): self
    {
        $clone = clone $this;
        $clone->customerMail = $customerMail;

        return $clone;
    }

    /**
     * @param list<string> $types keys of the mails that go out
     */
    public function withStatusMailsOn(array $types): self
    {
        $clone = clone $this;
        foreach ($types as $type) {
            $clone->statusMails[$type] = [
                ...StatusMail::fromArray($this->statusMails[$type] ?? [])->toArray(),
                'enabled' => true,
            ];
        }

        return $clone;
    }

    public function withStatusMail(LifecycleMailTypeInterface $type, StatusMail $mail): self
    {
        $clone = clone $this;
        $clone->statusMails = [
            ...$this->statusMails ?? [],
            $type->key() => $mail->toArray(),
        ];

        return $clone;
    }

    /**
     * Unset values are not stored, so an all-default branding clears the column.
     */
    public function withMailBranding(MailBranding $branding): self
    {
        $data = array_filter($branding->toArray(), static fn (mixed $value): bool => $value !== null);

        $clone = clone $this;
        $clone->mailBranding = $data === [] ? null : $data;

        return $clone;
    }
}
