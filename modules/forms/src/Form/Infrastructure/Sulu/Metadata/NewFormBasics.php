<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Infrastructure\Sulu\Metadata;

use Yiggle\Hive\Form\Infrastructure\Sulu\Admin\FormLocaleValuesProvider;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormBuilder;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsSectionBuilder;

/**
 * What every new form is asked: its name and, on a site with more than one, its language, as it starts with questions in it.
 *
 * @internal
 */
final readonly class NewFormBasics
{
    /**
     * The default of the site and that language itself.
     */
    private const int ONE_LANGUAGE = 2;

    public function __construct(
        private ?FormLocaleValuesProvider $languages = null,
    ) {
    }

    /**
     * @param string $info the translation key of what to know first
     */
    public function addTo(AdminFormBuilder $form, string $info = 'yiggle_hive.form.settings.add.info'): SettingsSectionBuilder
    {
        $section = $form->section('general')
            ->title('yiggle_hive.form.settings.add.title')
            ->help($info);
        $section->text('title', 'yiggle_hive.form.title')->colspan(8)->required();
        if (\count($this->languages?->getValues() ?? []) > self::ONE_LANGUAGE) {
            $section->singleSelect('locale', 'yiggle_hive.form.locale')->colspan(4)
                ->defaultValue(FormLocaleValuesProvider::DEFAULT)
                ->choicesFrom(FormLocaleValuesProvider::class);
        }

        return $section;
    }
}
