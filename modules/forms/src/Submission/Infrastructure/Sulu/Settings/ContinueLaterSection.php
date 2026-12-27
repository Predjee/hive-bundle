<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Infrastructure\Sulu\Settings;

use Yiggle\Hive\Form\Application\Admin\Settings\FormSettingsSectionInterface;
use Yiggle\Hive\Form\Application\Admin\Settings\FormSettingsTab;
use Yiggle\Hive\Form\Application\Admin\Settings\SettingsPayload;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsSectionBuilder;

/**
 * @internal
 */
final readonly class ContinueLaterSection implements FormSettingsSectionInterface
{
    private const string LATER = 'continueLater';

    #[\Override]
    public static function key(): string
    {
        return 'submission.continue_later';
    }

    #[\Override]
    public static function payloadKeys(): array
    {
        return [self::LATER];
    }

    #[\Override]
    public function tab(): string
    {
        return FormSettingsTab::SETTINGS;
    }

    #[\Override]
    public function position(): int
    {
        return 360;
    }

    #[\Override]
    public function isAvailable(): bool
    {
        return true;
    }

    #[\Override]
    public function build(SettingsSectionBuilder $section): void
    {
        $section->title('yiggle_hive.submission.continue_later.title')
            ->help('yiggle_hive.submission.continue_later.info');
        $section->switch(self::LATER, 'yiggle_hive.submission.continue_later.label')
            ->help('yiggle_hive.submission.continue_later.hint');
    }

    #[\Override]
    public function read(FormInterface $form): array
    {
        return [
            self::LATER => $form->getSubmissionSettings()->continuesLater(),
        ];
    }

    #[\Override]
    public function write(FormInterface $form, array $payload): void
    {
        $form->changeSubmissionSettings($form->getSubmissionSettings()->withContinueLater(new SettingsPayload($payload)->bool(self::LATER) ?? $form->getSubmissionSettings()->continuesLater()));
    }
}
