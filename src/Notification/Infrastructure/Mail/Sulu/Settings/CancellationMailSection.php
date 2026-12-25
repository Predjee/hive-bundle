<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Infrastructure\Mail\Sulu\Settings;

use Yiggle\Hive\Form\Application\Admin\Settings\FormSettingsSectionInterface;
use Yiggle\Hive\Form\Application\Admin\Settings\FormSettingsSummaryInterface;
use Yiggle\Hive\Form\Application\Admin\Settings\FormSettingsTab;
use Yiggle\Hive\Form\Application\Admin\Settings\SettingsSummary;
use Yiggle\Hive\Form\Application\Admin\Settings\StatusMailFields;
use Yiggle\Hive\Form\Domain\Mail\RegistrationMailType;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsSectionBuilder;

/**
 * Stored in the form's mail settings under its lifecycle mail key.
 *
 * @internal
 */
final readonly class CancellationMailSection implements FormSettingsSectionInterface, FormSettingsSummaryInterface
{
    private const string PREFIX = 'cancelledMail';

    #[\Override]
    public static function key(): string
    {
        return 'mail.cancellation_mail';
    }

    #[\Override]
    public static function payloadKeys(): array
    {
        return StatusMailFields::payloadKeys(self::PREFIX);
    }

    #[\Override]
    public function tab(): string
    {
        return FormSettingsTab::EMAILS;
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
        $section->title('yiggle_hive.form.email.section_cancellation')
            ->help('yiggle_hive.form.email.section_cancellation_info');

        $section->switch(self::mail()->enabledKey(), 'yiggle_hive.form.email.cancelled_mail');
        self::mail()->build($section, textHelp: 'yiggle_hive.form.email.cancelled_text_info');
    }

    #[\Override]
    public function read(FormInterface $form): array
    {
        return self::mail()->read($form);
    }

    #[\Override]
    public function summary(FormInterface $form): SettingsSummary
    {
        return new SettingsSummary('yiggle_hive.form.email.section_cancellation_summary', [
            'enabled' => $form->getMailSettings()->getStatusMail(RegistrationMailType::RegistrationCancelled)->enabled ? 'yes' : 'no',
        ]);
    }

    #[\Override]
    public function write(FormInterface $form, array $payload): void
    {
        self::mail()->write($form, $payload);
    }

    private static function mail(): StatusMailFields
    {
        return new StatusMailFields(RegistrationMailType::RegistrationCancelled, self::PREFIX);
    }
}
