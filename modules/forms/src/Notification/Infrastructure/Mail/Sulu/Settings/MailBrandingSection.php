<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Infrastructure\Mail\Sulu\Settings;

use Yiggle\Hive\Form\Application\Admin\Settings\FormSettingsSectionInterface;
use Yiggle\Hive\Form\Application\Admin\Settings\FormSettingsSummaryInterface;
use Yiggle\Hive\Form\Application\Admin\Settings\FormSettingsTab;
use Yiggle\Hive\Form\Application\Admin\Settings\SettingsPayload;
use Yiggle\Hive\Form\Application\Admin\Settings\SettingsSummary;
use Yiggle\Hive\Form\Application\Mail\MailTemplateRegistry;
use Yiggle\Hive\Form\Domain\Mail\MailBranding;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Shared\Application\Admin\Brand\HouseStyleLink;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsSectionBuilder;

/**
 * The template choice only shows when a developer registered templates.
 *
 * @internal
 */
final readonly class MailBrandingSection implements FormSettingsSectionInterface, FormSettingsSummaryInterface
{
    private const string HOUSE_STYLE_OPEN = 'mailHouseStyleOpen';

    public function __construct(
        private MailTemplateRegistry $templates,
        private HouseStyleLink $link,
    ) {
    }

    #[\Override]
    public static function key(): string
    {
        return 'mail.branding';
    }

    #[\Override]
    public static function payloadKeys(): array
    {
        return ['mailFooterText', 'mailTemplate'];
    }

    #[\Override]
    public function tab(): string
    {
        return FormSettingsTab::EMAILS;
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
        $section->colspan(6)
            ->title('yiggle_hive.form.email.section_branding')
            ->help('yiggle_hive.form.email.section_branding_info')
            ->technical();
        $section->textArea('mailFooterText', 'yiggle_hive.form.email.footer_text')
            ->help('yiggle_hive.form.email.footer_text_help');

        $choices = $this->templates->choices();
        if ($choices !== []) {
            $section->singleSelect('mailTemplate', 'yiggle_hive.form.email.template')
                ->choices([
                    '' => 'yiggle_hive.form.email.template_default',
                ] + $choices);
        }
        $this->link->add($section, self::HOUSE_STYLE_OPEN);
    }

    #[\Override]
    public function read(FormInterface $form): array
    {
        $branding = $form->getMailSettings()->getMailBranding();

        return [
            self::HOUSE_STYLE_OPEN => $this->link->canOpen(),
            'mailFooterText' => $branding->footerText,
            'mailTemplate' => $branding->template,
        ];
    }

    #[\Override]
    public function summary(FormInterface $form): SettingsSummary
    {
        $branding = $form->getMailSettings()->getMailBranding();
        $parts = [
            'footer' => $branding->footerText !== null,
            'design' => $branding->template !== null,
        ];

        return new SettingsSummary('yiggle_hive.form.email.section_branding_summary', [
            'changed' => \count(array_filter($parts)),
            ...array_map(static fn (bool $own): string => $own ? 'yes' : 'no', $parts),
        ]);
    }

    /**
     * A template that is no longer registered falls back to the default.
     */
    #[\Override]
    public function write(FormInterface $form, array $payload): void
    {
        $values = new SettingsPayload($payload);
        $mail = $form->getMailSettings();
        $current = $mail->getMailBranding();
        $template = $values->stringOr('mailTemplate', $current->template);

        $form->changeMailSettings($mail->withMailBranding(new MailBranding(
            $values->stringOr('mailFooterText', $current->footerText),
            $this->templates->has($template) ? $template : null,
        )));
    }
}
