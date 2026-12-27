<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Infrastructure\Sulu\Settings;

use Yiggle\Hive\Form\Application\Admin\Settings\FormSettingsSectionInterface;
use Yiggle\Hive\Form\Application\Admin\Settings\FormSettingsSummaryInterface;
use Yiggle\Hive\Form\Application\Admin\Settings\FormSettingsTab;
use Yiggle\Hive\Form\Application\Admin\Settings\SettingsSummary;
use Yiggle\Hive\Form\Application\Admin\Settings\StatusMailFields;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Payment\Domain\Mail\StatusMailType;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsSectionBuilder;

/**
 * Stored in the form's mail settings under their lifecycle mail key; only the admin fields live here.
 *
 * @internal
 */
final readonly class PaymentMailsSection implements FormSettingsSectionInterface, FormSettingsSummaryInterface
{
    private const string REQUEST = 'requestMail';

    private const string FAILED = 'failedMail';

    private const string REMINDER = 'reminderMail';

    private const string REFUNDED = 'refundedMail';

    #[\Override]
    public static function key(): string
    {
        return 'commerce.payment_mails';
    }

    #[\Override]
    public static function payloadKeys(): array
    {
        return [
            ...StatusMailFields::payloadKeys(self::FAILED),
            ...StatusMailFields::payloadKeys(self::REMINDER),
            ...StatusMailFields::payloadKeys(self::REFUNDED),
            ...StatusMailFields::payloadKeys(self::REQUEST),
        ];
    }

    #[\Override]
    public function tab(): string
    {
        return FormSettingsTab::PAYMENT;
    }

    #[\Override]
    public function position(): int
    {
        return 250;
    }

    #[\Override]
    public function isAvailable(): bool
    {
        return true;
    }

    #[\Override]
    public function build(SettingsSectionBuilder $section): void
    {
        $section->title('yiggle_hive.form.email.section_payment')
            ->help('yiggle_hive.form.email.section_payment_info');

        [$failed, $reminder, $refunded, $request] = self::mails();
        $section->switch($failed->enabledKey(), 'yiggle_hive.form.email.payment_failed_mail')->visibleIf(PaymentConditions::ONLINE);
        $failed->build($section, PaymentConditions::ONLINE);

        $section->switch($reminder->enabledKey(), 'yiggle_hive.form.email.payment_reminder_mail')->colspan(6)->visibleIf(PaymentConditions::ONLINE);
        $section->number($reminder->afterHoursKey(), 'yiggle_hive.form.email.payment_reminder_after')->colspan(6)
            ->visibleIf(PaymentConditions::ONLINE . ' && ' . $reminder->enabledKey() . ' == true');
        $reminder->build($section, PaymentConditions::ONLINE);

        $section->switch($refunded->enabledKey(), 'yiggle_hive.form.email.payment_refunded_mail')->visibleIf(PaymentConditions::ONLINE);
        $refunded->build($section, PaymentConditions::ONLINE, 'yiggle_hive.form.email.refund_text_info');

        $section->field(self::REQUEST . 'Heading', 'hive_view_link', 'yiggle_hive.form.email.payment_request_mail')->visibleIf(PaymentConditions::ONLINE);
        $request->build($section, PaymentConditions::ONLINE);
    }

    #[\Override]
    public function read(FormInterface $form): array
    {
        return array_merge(...array_map(static fn (StatusMailFields $mail): array => $mail->read($form), self::mails()));
    }

    #[\Override]
    public function summary(FormInterface $form): SettingsSummary
    {
        $failed = $form->getMailSettings()->getStatusMail(StatusMailType::PaymentFailed);
        $reminder = $form->getMailSettings()->getStatusMail(StatusMailType::PaymentReminder);
        $refunded = $form->getMailSettings()->getStatusMail(StatusMailType::PaymentRefunded);

        return new SettingsSummary('yiggle_hive.form.email.section_payment_summary', [
            'failed' => $failed->enabled ? 'yes' : 'no',
            'reminder' => $reminder->enabled ? 'yes' : 'no',
            'hours' => $reminder->afterHours,
            'refunded' => $refunded->enabled ? 'yes' : 'no',
        ]);
    }

    #[\Override]
    public function write(FormInterface $form, array $payload): void
    {
        foreach (self::mails() as $mail) {
            $mail->write($form, $payload);
        }
    }

    /**
     * @return array{StatusMailFields, StatusMailFields, StatusMailFields, StatusMailFields} payment failed, reminder, refunded and request
     */
    private static function mails(): array
    {
        return [
            new StatusMailFields(StatusMailType::PaymentFailed, self::FAILED),
            new StatusMailFields(StatusMailType::PaymentReminder, self::REMINDER),
            new StatusMailFields(StatusMailType::PaymentRefunded, self::REFUNDED),
            new StatusMailFields(StatusMailType::PaymentRequest, self::REQUEST),
        ];
    }
}
