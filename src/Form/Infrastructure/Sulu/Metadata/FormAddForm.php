<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Infrastructure\Sulu\Metadata;

use Yiggle\Hive\Form\Application\Admin\FormAdminKeys;
use Yiggle\Hive\Form\Application\Template\FormTemplates;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormBuilder;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormInterface;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsChoiceCard;

/**
 * The other settings follow once the form exists.
 *
 * @internal
 */
final readonly class FormAddForm implements AdminFormInterface
{
    public function __construct(
        private NewFormBasics $basics,
        private FormTemplates $templates,
    ) {
    }

    #[\Override]
    public static function key(): string
    {
        return FormAdminKeys::FORM_ADD;
    }

    #[\Override]
    public function build(AdminFormBuilder $form): void
    {
        $cards = [];
        foreach ($this->templates->all() as $template) {
            $cards[$template->key()] = new SettingsChoiceCard($template->label(), $template->description(), $template->icon());
        }
        $this->basics->addTo($form)->field('template', 'hive_choice_cards', 'yiggle_hive.form.template.choose')->required()->cards([
            ...$cards,
            FormTemplates::BLANK => new SettingsChoiceCard('yiggle_hive.form.template.blank.label', 'yiggle_hive.form.template.blank.description', 'plus'),
        ]);
    }
}
