<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Domain\Model;

use Yiggle\Hive\Form\Domain\Webhook\Webhook;

/**
 * Hosts extend BaseForm and never implement this interface, so a minor release may add methods. The steps and the mail,
 * availability and completion settings are edited in the admin only, hence `@internal`.
 *
 * @api
 * @use-only
 */
interface FormInterface
{
    /**
     * 0 keeps submissions forever.
     */
    public const array RETENTION_CHOICES = [3, 6, 12, 24, 0];

    public function getUuid(): string;

    public static function getResourceKey(): string;

    public function getResourceId(): int|string;

    public function getTitle(): string;

    public function rename(string $title): self;

    /**
     * @return list<Webhook>
     */
    public function getWebhooks(): array;

    /**
     * @param list<Webhook> $webhooks
     */
    public function connectWebhooks(array $webhooks): self;

    public function getSubmissionSettings(): SubmissionSettings;

    public function changeSubmissionSettings(SubmissionSettings $submissionSettings): self;

    public function isPublished(): bool;

    /**
     * @internal
     */
    public function publish(): void;

    /**
     * @internal
     */
    public function unpublish(): void;

    /**
     * @internal
     */
    public function getMailSettings(): MailSettings;

    /**
     * @internal
     */
    public function changeMailSettings(MailSettings $mailSettings): self;

    /**
     * @internal
     */
    public function getAvailabilitySettings(): AvailabilitySettings;

    /**
     * @internal
     */
    public function changeAvailability(AvailabilitySettings $availabilitySettings): self;

    /**
     * @internal
     */
    public function getCompletionMessages(): CompletionMessages;

    /**
     * @internal
     */
    public function changeCompletionMessages(CompletionMessages $completionMessages): self;

    /**
     * @internal
     *
     * @return iterable<int, Step>
     */
    public function getSteps(): iterable;

    /**
     * `form` for the bundle's own forms.
     */
    /**
     * @internal
     */
    public function formSteps(): FormSteps;

    public function getKind(): string;

    public function getRenderVariant(): RenderVariant;

    public function renderAs(RenderVariant $renderVariant): self;

    public function getRevision(): int;

    public function bumpRevision(): void;

    /**
     * The data stays until the trash item is removed for good.
     */
    public function moveToTrash(\DateTimeImmutable $at): void;

    public function restoreFromTrash(): void;

    public function isTrashed(): bool;
}
