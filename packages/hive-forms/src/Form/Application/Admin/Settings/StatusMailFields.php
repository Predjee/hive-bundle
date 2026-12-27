<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Admin\Settings;

use Yiggle\Hive\Form\Application\Validation\InvalidFormDefinition;
use Yiggle\Hive\Form\Domain\Mail\LifecycleMailTypeInterface;
use Yiggle\Hive\Form\Domain\Mail\StatusMail;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsSectionBuilder;
use Yiggle\Hive\Shared\Domain\Joined;

/**
 * The subject and text of one lifecycle mail in a settings section of yours, stored with the form's other mails. A type
 * that is not always on also has a switch, which the section adds under `enabledKey()`.
 *
 * @api
 */
final readonly class StatusMailFields
{
    /**
     * @param string $prefix of the payload keys, unique among all sections
     */
    public function __construct(
        private LifecycleMailTypeInterface $type,
        private string $prefix,
    ) {
    }

    /**
     * For `FormSettingsSectionInterface::payloadKeys()`.
     *
     * @return list<string>
     */
    public static function payloadKeys(string $prefix): array
    {
        return [$prefix . 'Enabled', $prefix . 'AfterHours', $prefix . 'Subject', $prefix . 'Text'];
    }

    public function enabledKey(): string
    {
        return $this->prefix . 'Enabled';
    }

    /**
     * The delay of a mail that is not sent at once; the section adds the field.
     */
    public function afterHoursKey(): string
    {
        return $this->prefix . 'AfterHours';
    }

    /**
     * @param string|null $visibleIf   a jexl condition; a mail with a switch also waits for its switch
     * @param string      $textHelp    says what the mail says without a text of its own
     * @param string      $subjectHelp the same of its subject
     */
    public function build(SettingsSectionBuilder $section, ?string $visibleIf = null, string $textHelp = 'yiggle_hive.form.email.status_text_info', string $subjectHelp = 'yiggle_hive.form.email.status_subject_info'): void
    {
        $condition = Joined::with(' && ', [$visibleIf, $this->type->isAlwaysOn() ? null : $this->enabledKey() . ' == true']);
        $subject = $section->field($this->prefix . 'Subject', 'hive_mail_subject', 'yiggle_hive.form.email.status_subject')->help($subjectHelp);
        $text = $section->field($this->prefix . 'Text', 'hive_mail_text', 'yiggle_hive.form.email.status_text')->help($textHelp);
        if ($condition !== '') {
            $subject->visibleIf($condition);
            $text->visibleIf($condition);
        }
    }

    /**
     * For `FormSettingsSectionInterface::read()`.
     *
     * @return array<string, string|int|bool|null>
     */
    public function read(FormInterface $form): array
    {
        $mail = $form->getMailSettings()->getStatusMail($this->type);

        return [
            $this->enabledKey() => $mail->enabled,
            $this->afterHoursKey() => $mail->afterHours,
            $this->prefix . 'Subject' => $mail->subject,
            $this->prefix . 'Text' => $mail->text,
        ];
    }

    /**
     * For `FormSettingsSectionInterface::write()`. A missing switch or delay keeps what is stored; the admin always sends
     * subject and text.
     *
     * @param array<string, mixed> $payload
     * @throws InvalidFormDefinition
     */
    public function write(FormInterface $form, array $payload): void
    {
        $settings = $form->getMailSettings();
        $current = $settings->getStatusMail($this->type);
        $enabled = $payload[$this->enabledKey()] ?? null;
        $afterHours = $payload[$this->afterHoursKey()] ?? null;
        $subject = $payload[$this->prefix . 'Subject'] ?? null;
        $text = $payload[$this->prefix . 'Text'] ?? null;

        try {
            $mail = new StatusMail(
                \is_bool($enabled) ? $enabled : $current->enabled,
                \is_string($subject) && trim($subject) !== '' ? $subject : null,
                \is_string($text) && trim(strip_tags($text)) !== '' ? $text : null,
                \is_int($afterHours) ? $afterHours : $current->afterHours,
            );
        } catch (\InvalidArgumentException $exception) {
            throw new InvalidFormDefinition($exception->getMessage(), 0, $exception);
        }
        $form->changeMailSettings($settings->withStatusMail($this->type, $mail));
    }
}
