<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Infrastructure\Sulu\Settings;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Form\Application\Admin\Settings\FormSettingsSectionInterface;
use Yiggle\Hive\Form\Application\Admin\Settings\FormSettingsSummaryInterface;
use Yiggle\Hive\Form\Application\Admin\Settings\FormSettingsTab;
use Yiggle\Hive\Form\Application\Admin\Settings\SettingsPayload;
use Yiggle\Hive\Form\Application\Admin\Settings\SettingsSummary;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsSectionBuilder;
use Yiggle\Hive\Shared\Domain\WholeNumber;

/**
 * @internal
 */
final readonly class FormPrivacySection implements FormSettingsSectionInterface, FormSettingsSummaryInterface
{
    private const string DEFAULT_RETENTION = 'default';

    public function __construct(
        #[Autowire(param: 'yiggle_hive.retention.months')]
        private ?int $siteRetentionMonths = null,
    ) {
    }

    #[\Override]
    public static function key(): string
    {
        return 'form.privacy';
    }

    #[\Override]
    public static function payloadKeys(): array
    {
        return ['retentionMonths', 'captchaEnabled'];
    }

    #[\Override]
    public function tab(): string
    {
        return FormSettingsTab::SETTINGS;
    }

    #[\Override]
    public function position(): int
    {
        return 400;
    }

    #[\Override]
    public function isAvailable(): bool
    {
        return true;
    }

    #[\Override]
    public function build(SettingsSectionBuilder $section): void
    {
        $section->colspan(6)->title('yiggle_hive.form.settings.privacy.title')
            ->help('yiggle_hive.form.settings.privacy.info');
        $section->singleSelect('retentionMonths', 'yiggle_hive.submission.retention.title')
            ->help('yiggle_hive.submission.retention.info')
            ->defaultValue(12)
            ->choices([
                self::DEFAULT_RETENTION => 'yiggle_hive.submission.retention.default',
                3 => 'yiggle_hive.submission.retention.m3',
                6 => 'yiggle_hive.submission.retention.m6',
                12 => 'yiggle_hive.submission.retention.m12',
                24 => 'yiggle_hive.submission.retention.m24',
                0 => 'yiggle_hive.submission.retention.forever',
            ]);
        $section->switch('captchaEnabled', 'yiggle_hive.form.captcha')
            ->help('yiggle_hive.form.captcha_info');
    }

    #[\Override]
    public function read(FormInterface $form): array
    {
        return [
            'retentionMonths' => $form->getSubmissionSettings()->getRetentionMonths() === null ? self::DEFAULT_RETENTION : (string) $form->getSubmissionSettings()->getRetentionMonths(),
            'captchaEnabled' => $form->getSubmissionSettings()->isCaptchaEnabled(),
        ];
    }

    #[\Override]
    public function write(FormInterface $form, array $payload): void
    {
        $values = new SettingsPayload($payload);
        $form->changeSubmissionSettings($form->getSubmissionSettings()->withRetentionMonths($this->retentionMonths($values->intOrString('retentionMonths'), $form->getSubmissionSettings()->getRetentionMonths())));
        $form->changeSubmissionSettings($form->getSubmissionSettings()->withCaptcha($values->bool('captchaEnabled') ?? $form->getSubmissionSettings()->isCaptchaEnabled()));
    }

    #[\Override]
    public function summary(FormInterface $form): SettingsSummary
    {
        // Without a site-wide period, "default" never deletes anything on its own.
        $months = $form->getSubmissionSettings()->getRetentionMonths() ?? $this->siteRetentionMonths ?? 0;

        return new SettingsSummary('yiggle_hive.form.settings.privacy.summary', [
            'retention' => $months === 0 ? 'forever' : 'months',
            'months' => $months,
            'captcha' => $form->getSubmissionSettings()->isCaptchaEnabled() ? 'on' : 'off',
            // Lets the admin recompute the sentence while the editor picks the site default.
            'siteMonths' => $this->siteRetentionMonths ?? 0,
        ]);
    }

    /**
     * "default" follows `yiggle_hive.retention.months`; "0" keeps submissions forever.
     */
    private function retentionMonths(int|string|null $choice, ?int $current): ?int
    {
        return match (true) {
            $choice === null => $current,
            $choice === self::DEFAULT_RETENTION => null,
            \in_array(WholeNumber::of($choice), FormInterface::RETENTION_CHOICES, true) => WholeNumber::of($choice),
            default => $current,
        };
    }
}
