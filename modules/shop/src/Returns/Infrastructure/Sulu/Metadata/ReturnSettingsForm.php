<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\Infrastructure\Sulu\Metadata;

use Yiggle\Hive\Returns\Application\Admin\ReturnsAdminKeys;
use Yiggle\Hive\Returns\Domain\Model\ReturnSettings;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormBuilder;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormInterface;

/**
 * @internal
 */
final readonly class ReturnSettingsForm implements AdminFormInterface
{
    private const string LABEL = 'yiggle_hive.returns.settings.';

    private const string OTHER_ADDRESS = 'otherAddress == true';

    #[\Override]
    public static function key(): string
    {
        return ReturnsAdminKeys::RESOURCE_KEY_SETTINGS;
    }

    #[\Override]
    public function build(AdminFormBuilder $form): void
    {
        $when = $form->section('when')->title(self::LABEL . 'when')->help(self::LABEL . 'when_info');
        $when->number('days', self::LABEL . 'days')->colspan(6)->param('min', 1)->param('max', ReturnSettings::MAX_DAYS)->help(self::LABEL . 'days_info');
        $when->switch('onSite', self::LABEL . 'on_site')->colspan(12)->help(self::LABEL . 'on_site_info');

        $how = $form->section('how')->title(self::LABEL . 'how')->help(self::LABEL . 'how_info');
        $how->singleSelect('label', self::LABEL . 'label')->colspan(12)->help(self::LABEL . 'label_info')->choicesFrom(ReturnLabelValuesProvider::class);
        $how->switch('otherAddress', self::LABEL . 'other_address')->colspan(12)->help(self::LABEL . 'other_address_info');
        foreach ([
            'name' => 12,
            'street' => 12,
            'postalCode' => 4,
            'city' => 8,
        ] as $name => $width) {
            $how->text($name, self::LABEL . 'address.' . $name)->colspan($width)->visibleIf(self::OTHER_ADDRESS);
        }
        $how->textArea('instructions', self::LABEL . 'instructions')->colspan(12)->help(self::LABEL . 'instructions_info');
    }
}
