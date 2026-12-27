<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Infrastructure\Mail\Sulu\Settings;

use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Yiggle\Hive\Form\Application\Admin\AdminConditionParser;
use Yiggle\Hive\Form\Application\Admin\Settings\FormSettingsSectionInterface;
use Yiggle\Hive\Form\Application\Admin\Settings\FormSettingsSummaryInterface;
use Yiggle\Hive\Form\Application\Admin\Settings\FormSettingsTab;
use Yiggle\Hive\Form\Application\Admin\Settings\SettingsPayload;
use Yiggle\Hive\Form\Application\Admin\Settings\SettingsSummary;
use Yiggle\Hive\Form\Application\Condition\ConditionFieldTypes;
use Yiggle\Hive\Form\Application\Pricing\FormPaymentProfileInterface;
use Yiggle\Hive\Form\Application\Validation\InvalidFormDefinition;
use Yiggle\Hive\Form\Domain\Mail\AdminMailMode;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Notification\Application\Mail\Template\MailVariableBuilder;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsSectionBuilder;

/**
 * @internal
 */
final readonly class AdminMailSection implements FormSettingsSectionInterface, FormSettingsSummaryInterface
{
    private const string MODE = 'adminMailMode';

    private const string PER_SUBMISSION = self::MODE . ' == "' . AdminMailMode::PerSubmission->value . '"';

    public function __construct(
        private ConditionFieldTypes $conditionFieldTypes,
        private FormPaymentProfileInterface $payments,
        private AdminConditionParser $conditions,
        private ValidatorInterface $validator,
        private MailVariableBuilder $variables,
    ) {
    }

    #[\Override]
    public static function key(): string
    {
        return 'mail.admin_mail';
    }

    #[\Override]
    public static function payloadKeys(): array
    {
        return [
            self::MODE, 'subject', 'mailTextAdmin', 'includeFormCopyInAdminMail',
            'includeReceiptInAdminMail', 'receivers',
        ];
    }

    #[\Override]
    public function tab(): string
    {
        return FormSettingsTab::EMAILS;
    }

    #[\Override]
    public function position(): int
    {
        return 100;
    }

    #[\Override]
    public function isAvailable(): bool
    {
        return true;
    }

    #[\Override]
    public function build(SettingsSectionBuilder $section): void
    {
        $section->title('yiggle_hive.form.email.section_admin')
            ->help('yiggle_hive.form.email.section_admin_info');
        $section->singleSelect(self::MODE, 'yiggle_hive.form.email.admin_mail_mode')
            ->help('yiggle_hive.form.email.admin_mail_mode_info')
            ->defaultValue(AdminMailMode::PerSubmission->value)
            ->choices([
                AdminMailMode::PerSubmission->value => 'yiggle_hive.form.email.admin_mail_modes.per_submission',
                AdminMailMode::DailyDigest->value => 'yiggle_hive.form.email.admin_mail_modes.daily_digest',
                AdminMailMode::None->value => 'yiggle_hive.form.email.admin_mail_modes.none',
            ]);

        $fieldTypes = json_encode($this->conditionFieldTypes->all(), \JSON_THROW_ON_ERROR);
        $section->field('receivers', 'hive_recipients', 'yiggle_hive.form.email.receivers')
            ->help('yiggle_hive.form.email.receivers_info')
            ->param('field_types', $fieldTypes);

        $section->field('subject', 'hive_mail_subject', 'yiggle_hive.form.email.subject_admin')
            ->visibleIf(self::PER_SUBMISSION);
        $section->field('mailTextAdmin', 'hive_mail_text', 'yiggle_hive.form.email.admin_email_text')
            ->visibleIf(self::PER_SUBMISSION);
        $section->switch('includeFormCopyInAdminMail', 'yiggle_hive.form.email.include_copy_admin')->colspan(6)
            ->visibleIf(self::PER_SUBMISSION);
        if ($this->payments->offersPrices()) {
            $section->switch('includeReceiptInAdminMail', 'yiggle_hive.form.email.include_receipt')->colspan(6)
                ->visibleIf(self::PER_SUBMISSION . ' && ' . MailFormFacts::RECEIPT_APPLIES);
        }
    }

    /**
     * The facts of {@see MailFormFacts} are read here once for every mail setting, also those on other tabs.
     */
    #[\Override]
    public function read(FormInterface $form): array
    {
        $mail = $form->getMailSettings();

        return [
            MailFormFacts::COSTS_MONEY => $this->payments->costsMoney($form),
            MailFormFacts::VARIABLES => $this->variables->generalVariableNames($form),
            self::MODE => $mail->adminMail()->mode()->value,
            'subject' => $mail->adminMail()->subject(),
            'mailTextAdmin' => $mail->adminMail()->text(),
            'includeFormCopyInAdminMail' => $mail->adminMail()->includesFormCopy(),
            'includeReceiptInAdminMail' => $mail->adminMail()->includesReceipt(),
            'receivers' => array_values(array_map(static fn (array $receiver): array => [
                'type' => $receiver['type'],
                'email' => $receiver['email'],
                'name' => $receiver['name'] ?? null,
                'receiverType' => $receiver['receiverType'] ?? $receiver['type'],
                'conditions' => $receiver['conditions'] ?? null,
            ], $mail->adminMail()->receivers())),
        ];
    }

    #[\Override]
    public function write(FormInterface $form, array $payload): void
    {
        $values = new SettingsPayload($payload);
        $mail = $form->getMailSettings();
        $mode = $values->string(self::MODE);

        $admin = $mail->adminMail();
        $admin = $admin
            ->withMode($mode === null ? $admin->mode() : $this->mode($mode))
            ->withSubject($values->stringOr('subject', $admin->subject()))
            ->withText($values->stringOr('mailTextAdmin', $admin->text()))
            ->withFormCopy($values->bool('includeFormCopyInAdminMail') ?? $admin->includesFormCopy())
            ->withReceipt($values->bool('includeReceiptInAdminMail') ?? $admin->includesReceipt());

        $receivers = $values->rows('receivers');
        if ($receivers !== null) {
            $admin = $admin->withReceivers(array_map($this->receiver(...), $receivers));
        }

        $form->changeMailSettings($mail->withAdminMail($admin));
    }

    #[\Override]
    public function summary(FormInterface $form): SettingsSummary
    {
        $mail = $form->getMailSettings();
        $receivers = array_values(array_filter($mail->adminMail()->receivers(), static fn (array $receiver): bool => trim($receiver['email']) !== ''));
        usort($receivers, static fn (array $a, array $b): int => (($a['receiverType'] ?? 'to') !== 'to') <=> (($b['receiverType'] ?? 'to') !== 'to'));
        $mode = $mail->adminMail()->mode();
        $missing = $mode->mailsTheOrganisation() && $receivers === [];

        return new SettingsSummary('yiggle_hive.form.email.section_admin_summary', [
            'state' => match (true) {
                ! $mode->mailsTheOrganisation() => 'off',
                $missing => 'missing',
                $mode === AdminMailMode::DailyDigest => 'daily',
                default => 'on',
            },
            'to' => $receivers === [] ? '' : $receivers[0]['email'],
            'more' => max(0, \count($receivers) - 1),
        ], $missing ? 'yiggle_hive.form.overview.warnings.no_receivers' : null);
    }

    private function mode(string $value): AdminMailMode
    {
        return AdminMailMode::tryFrom($value)
            ?? throw InvalidFormDefinition::forSetting(self::MODE, 'yiggle_hive.form.email.admin_mail_mode_invalid');
    }

    /**
     * @param array<string, mixed> $row
     * @return array{type: string, email: string, name: string|null, receiverType: string, conditions?: array<string, mixed>}
     */
    private function receiver(array $row): array
    {
        $values = new SettingsPayload($row);
        $email = $values->string('email') ?? '';
        if ($this->validator->validate($email, [new NotBlank(), new Email()])->count() > 0) {
            throw InvalidFormDefinition::forSetting('receivers', 'yiggle_hive.form.email.receiver_email_invalid');
        }

        $receiver = [
            'email' => $email,
            'name' => $values->string('name'),
            'receiverType' => $values->string('receiverType') ?? 'to',
            'type' => $values->string('type') ?? 'receiver',
        ];
        $conditions = $this->conditions->parse($values->object('conditions'), $email)?->toArray();

        return $conditions === null ? $receiver : $receiver + [
            'conditions' => $conditions,
        ];
    }
}
