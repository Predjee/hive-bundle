<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Infrastructure\Sulu\Settings;

use Yiggle\Hive\Form\Application\Admin\Settings\FormSettingsSummaryInterface;
use Yiggle\Hive\Form\Application\Admin\Settings\FormSettingsTab;
use Yiggle\Hive\Form\Application\Admin\Settings\SecuredFormSettingsSectionInterface;
use Yiggle\Hive\Form\Application\Admin\Settings\SettingsSummary;
use Yiggle\Hive\Form\Application\Validation\InvalidFormDefinition;
use Yiggle\Hive\Form\Domain\Mail\StatusMail;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Invoicing\Domain\Mail\InvoiceMailType;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceMode;
use Yiggle\Hive\Invoicing\Domain\Model\ReminderSchedule;
use Yiggle\Hive\Invoicing\Domain\Repository\FormInvoiceSettingsRepositoryInterface;
use Yiggle\Hive\Payment\Application\Admin\PaymentAdminKeys;
use Yiggle\Hive\Payment\Infrastructure\Sulu\Settings\PaymentConditions;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsSectionBuilder;

/**
 * The days live with the form's invoice settings, the text with its other lifecycle mails. One text serves every
 * reminder; the editor inserts the reminder number where the wording should differ.
 *
 * @internal
 */
final readonly class InvoiceRemindersSection implements SecuredFormSettingsSectionInterface, FormSettingsSummaryInterface
{
    private const string PREFIX = 'yiggle_hive.commerce.invoice_reminders.';

    private const array DAYS = [
        'firstReminderDays' => self::PREFIX . 'days_1',
        'secondReminderDays' => self::PREFIX . 'days_2',
        'thirdReminderDays' => self::PREFIX . 'days_3',
    ];

    private const string SUBJECT = 'invoiceReminderSubject';

    private const string TEXT = 'invoiceReminderText';

    public function __construct(
        private FormInvoiceSettingsRepositoryInterface $settings,
    ) {
    }

    #[\Override]
    public function securityContext(): string
    {
        return PaymentAdminKeys::SECURITY_CONTEXT;
    }

    #[\Override]
    public static function key(): string
    {
        return 'commerce.invoice_reminders';
    }

    #[\Override]
    public static function payloadKeys(): array
    {
        return [...array_keys(self::DAYS), self::SUBJECT, self::TEXT];
    }

    #[\Override]
    public function tab(): string
    {
        return FormSettingsTab::PAYMENT;
    }

    #[\Override]
    public function position(): int
    {
        return 170;
    }

    #[\Override]
    public function isAvailable(): bool
    {
        return true;
    }

    #[\Override]
    public function build(SettingsSectionBuilder $section): void
    {
        $onPlacement = \sprintf('%s && invoiceMode == "%s"', PaymentConditions::COSTS_MONEY, InvoiceMode::OnPlacement->value);
        $section->title(self::PREFIX . 'title')
            ->help(self::PREFIX . 'info');
        foreach (self::DAYS as $key => $label) {
            $section->number($key, $label)->colspan(4)
                ->visibleIf($onPlacement)
                ->param('min', 1)
                ->param('max', ReminderSchedule::MAX_DAYS);
        }
        $sends = \sprintf('%s && (%s)', $onPlacement, implode(' || ', array_map(static fn (string $key): string => $key . ' > 0', array_keys(self::DAYS))));
        $section->field(self::SUBJECT, 'hive_mail_subject', 'yiggle_hive.form.email.status_subject')
            ->visibleIf($sends)
            ->help('yiggle_hive.form.email.status_subject_info');
        $section->field(self::TEXT, 'hive_mail_text', 'yiggle_hive.form.email.status_text')
            ->visibleIf($sends)
            ->help(self::PREFIX . 'text_info');
    }

    #[\Override]
    public function read(FormInterface $form): array
    {
        $days = $this->settings->remindersOf($form)->days;
        $mail = $form->getMailSettings()->getStatusMail(InvoiceMailType::InvoiceReminder);
        $values = [];
        foreach (array_keys(self::DAYS) as $index => $key) {
            $values[$key] = $days[$index] ?? null;
        }

        return $values + [
            self::SUBJECT => $mail->subject,
            self::TEXT => $mail->text,
        ];
    }

    #[\Override]
    public function summary(FormInterface $form): SettingsSummary
    {
        return new SettingsSummary(self::PREFIX . 'summary', [
            'count' => \count($this->settings->remindersOf($form)->days),
        ]);
    }

    /**
     * Without any of the day fields the stored days stay; the admin always sends subject and text.
     */
    #[\Override]
    public function write(FormInterface $form, array $payload): void
    {
        $reminders = array_intersect_key($payload, self::DAYS) === []
            ? $this->settings->remindersOf($form)
            : self::reminders($payload);
        $subject = $payload[self::SUBJECT] ?? null;
        $text = $payload[self::TEXT] ?? null;

        $this->settings->saveReminders($form, $reminders);
        $form->changeMailSettings($form->getMailSettings()->withStatusMail(InvoiceMailType::InvoiceReminder, new StatusMail(
            ! $reminders->isEmpty(),
            \is_string($subject) && trim($subject) !== '' ? $subject : null,
            \is_string($text) && trim(strip_tags($text)) !== '' ? $text : null,
        )));
    }

    /**
     * @param array<string, mixed> $payload
     */
    private static function reminders(array $payload): ReminderSchedule
    {
        $days = [];
        foreach (array_keys(self::DAYS) as $key) {
            $value = $payload[$key] ?? null;
            if ($value === null || $value === '') {
                continue;
            }
            $day = filter_var($value, \FILTER_VALIDATE_INT);
            if ($day === false) {
                throw InvalidFormDefinition::forSetting($key, self::PREFIX . 'days_invalid');
            }
            $days[] = $day;
        }

        try {
            return new ReminderSchedule($days);
        } catch (\InvalidArgumentException) {
            throw InvalidFormDefinition::forSetting(array_key_first(self::DAYS), self::PREFIX . 'days_invalid');
        }
    }
}
