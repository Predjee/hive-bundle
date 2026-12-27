<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Infrastructure\Sulu\Settings;

use Yiggle\Hive\Crm\Domain\Repository\FormsWithoutContactsInterface;
use Yiggle\Hive\Form\Application\Admin\Settings\FormSettingsSectionInterface;
use Yiggle\Hive\Form\Application\Admin\Settings\FormSettingsTab;
use Yiggle\Hive\Form\Application\Admin\Settings\SettingsPayload;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsSectionBuilder;

/**
 * @internal
 */
final readonly class ContactsSection implements FormSettingsSectionInterface
{
    private const string MAKES_CONTACTS = 'makesContacts';

    public function __construct(
        private FormsWithoutContactsInterface $without,
    ) {
    }

    #[\Override]
    public static function key(): string
    {
        return 'crm.contacts';
    }

    #[\Override]
    public static function payloadKeys(): array
    {
        return [self::MAKES_CONTACTS];
    }

    #[\Override]
    public function tab(): string
    {
        return FormSettingsTab::SETTINGS;
    }

    #[\Override]
    public function position(): int
    {
        return 375;
    }

    #[\Override]
    public function isAvailable(): bool
    {
        return true;
    }

    #[\Override]
    public function build(SettingsSectionBuilder $section): void
    {
        $section->title('yiggle_hive.crm.form.title')
            ->help('yiggle_hive.crm.form.info');
        $section->switch(self::MAKES_CONTACTS, 'yiggle_hive.crm.form.label')
            ->help('yiggle_hive.crm.form.hint');
    }

    #[\Override]
    public function read(FormInterface $form): array
    {
        return [
            self::MAKES_CONTACTS => ! $this->without->contains($form),
        ];
    }

    #[\Override]
    public function write(FormInterface $form, array $payload): void
    {
        match (new SettingsPayload($payload)->bool(self::MAKES_CONTACTS)) {
            true => $this->without->remove($form),
            false => $this->without->add($form),
            null => null,
        };
    }
}
