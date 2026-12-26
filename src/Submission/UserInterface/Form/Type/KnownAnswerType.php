<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Form\Type;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Shows nothing; the form theme only leaves its value for the rules in the browser.
 *
 * @extends AbstractType<list<string>>
 *
 * @internal
 */
final class KnownAnswerType extends AbstractType
{
    #[\Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'compound' => false,
            'label' => false,
            'required' => false,
            'disabled' => true,
        ]);
    }

    #[\Override]
    public function getBlockPrefix(): string
    {
        return 'hive_known_answer';
    }
}
