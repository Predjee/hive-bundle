<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Form\Type;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Yiggle\Hive\Form\Domain\FieldType\RatingScale;

/**
 * Radio buttons in a row, so it works with a keyboard and without a script.
 *
 * @extends AbstractType<mixed>
 *
 * @internal
 */
final class RatingType extends AbstractType
{
    #[\Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            RatingScale::SETTING => RatingScale::Stars,
            'low_label' => null,
            'high_label' => null,
            'expanded' => true,
            'choice_translation_domain' => false,
            'placeholder' => false,
        ]);
        $resolver->setAllowedTypes(RatingScale::SETTING, RatingScale::class);
        $resolver->setNormalizer('choices', static function (OptionsResolver $options): array {
            $scale = $options[RatingScale::SETTING];
            $values = $scale instanceof RatingScale ? $scale->values() : [];

            return array_combine($values, $values);
        });
    }

    #[\Override]
    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        $view->vars['as_stars'] = $options[RatingScale::SETTING] === RatingScale::Stars;
        $view->vars['low_label'] = $options['low_label'];
        $view->vars['high_label'] = $options['high_label'];
    }

    #[\Override]
    public function getParent(): string
    {
        return ChoiceType::class;
    }

    #[\Override]
    public function getBlockPrefix(): string
    {
        return 'hive_rating';
    }
}
