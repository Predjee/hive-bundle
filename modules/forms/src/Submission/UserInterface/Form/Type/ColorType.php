<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Form\Type;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Yiggle\Hive\Submission\UserInterface\FieldType\ColorCode;

/**
 * A code to type, with the picker of the browser beside it. The picker alone always has a colour, also of somebody who chose none.
 *
 * @extends AbstractType<mixed>
 *
 * @internal
 */
final class ColorType extends AbstractType
{
    #[\Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('tidy', ColorCode::tidy(...));
    }

    #[\Override]
    public function getParent(): string
    {
        return TidiedTextType::class;
    }

    #[\Override]
    public function getBlockPrefix(): string
    {
        return 'hive_color';
    }
}
