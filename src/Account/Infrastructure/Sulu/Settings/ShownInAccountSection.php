<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\Infrastructure\Sulu\Settings;

use Yiggle\Hive\Account\Domain\Repository\ShownFormsInterface;
use Yiggle\Hive\Form\Application\Admin\Settings\FormSettingsSectionInterface;
use Yiggle\Hive\Form\Application\Admin\Settings\FormSettingsTab;
use Yiggle\Hive\Form\Application\Admin\Settings\SettingsPayload;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsSectionBuilder;

/**
 * @internal
 */
final readonly class ShownInAccountSection implements FormSettingsSectionInterface
{
    private const string SHOWN = 'shownInAccount';

    public function __construct(
        private ShownFormsInterface $shown,
    ) {
    }

    #[\Override]
    public static function key(): string
    {
        return 'account.shown';
    }

    #[\Override]
    public static function payloadKeys(): array
    {
        return [self::SHOWN];
    }

    #[\Override]
    public function tab(): string
    {
        return FormSettingsTab::SETTINGS;
    }

    #[\Override]
    public function position(): int
    {
        return 380;
    }

    #[\Override]
    public function isAvailable(): bool
    {
        return true;
    }

    #[\Override]
    public function build(SettingsSectionBuilder $section): void
    {
        $section->title('yiggle_hive.account.form.title')
            ->help('yiggle_hive.account.form.info');
        $section->switch(self::SHOWN, 'yiggle_hive.account.form.label')
            ->help('yiggle_hive.account.form.hint');
    }

    #[\Override]
    public function read(FormInterface $form): array
    {
        return [
            self::SHOWN => $this->shown->contains($form),
        ];
    }

    #[\Override]
    public function write(FormInterface $form, array $payload): void
    {
        match (new SettingsPayload($payload)->bool(self::SHOWN)) {
            true => $this->shown->add($form),
            false => $this->shown->remove($form),
            null => null,
        };
    }
}
