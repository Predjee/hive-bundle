<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Form\Type;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * A line of text people write in more than one way, kept in one: `tidy` gets what was typed and gives what is stored.
 *
 * @extends AbstractType<mixed>
 *
 * @internal
 */
final class TidiedTextType extends AbstractType
{
    #[\Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $tidy = $options['tidy'];
        $builder->addViewTransformer(new CallbackTransformer(
            static fn (mixed $stored): mixed => $stored,
            static fn (mixed $typed): mixed => \is_string($typed) ? $tidy($typed) : $typed,
        ));
    }

    #[\Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setRequired('tidy')->setAllowedTypes('tidy', \Closure::class);
    }

    #[\Override]
    public function getParent(): string
    {
        return TextType::class;
    }
}
