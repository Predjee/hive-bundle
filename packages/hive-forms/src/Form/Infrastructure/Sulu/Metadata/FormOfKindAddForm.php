<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Infrastructure\Sulu\Metadata;

use Yiggle\Hive\Form\Application\Admin\FormAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormBuilder;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormInterface;

/**
 * A form of a kind of its own, such as a checkout, starts with what its kind asks for.
 *
 * @internal
 */
final readonly class FormOfKindAddForm implements AdminFormInterface
{
    public function __construct(
        private NewFormBasics $basics,
    ) {
    }

    #[\Override]
    public static function key(): string
    {
        return FormAdminKeys::FORM_ADD_OF_KIND;
    }

    #[\Override]
    public function build(AdminFormBuilder $form): void
    {
        $this->basics->addTo($form, 'yiggle_hive.form.settings.add.of_kind_info');
    }
}
