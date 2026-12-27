<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Form\Type;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Yiggle\Hive\Form\Domain\Calculation\AnswerNumbers;
use Yiggle\Hive\Form\Domain\Calculation\CalculationSettings;

/**
 * Shows the result and works it out again while the visitor types. Nothing is posted: the server works it out itself.
 *
 * @extends AbstractType<float>
 *
 * @internal
 */
final class CalculationType extends AbstractType
{
    #[\Override]
    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        $settings = $options['settings'];
        $settings instanceof CalculationSettings || throw new \LogicException('The "settings" option holds the settings of the calculation.');
        $numbers = new AnswerNumbers($options['answers']);
        $known = [];
        foreach ($settings->formula?->names() ?? [] as $name) {
            $known[$name] = $numbers->of($name);
        }
        $result = $form->getData();
        $view->vars['calculation'] = [
            'steps' => $settings->formula?->toArray() ?? [],
            'known' => (object) $known,
            'decimals' => $settings->decimals,
            'unit' => $settings->unit,
        ];
        $view->vars['result'] = \is_numeric($result) ? (float) $result : null;
        $view->vars['result_text'] = \is_numeric($result) ? $settings->text((float) $result, \Locale::getDefault()) : null;
    }

    #[\Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setRequired('settings');
        $resolver->setDefaults([
            'compound' => false,
            'required' => false,
            'disabled' => true,
            'answers' => [],
        ]);
        $resolver->setAllowedTypes('answers', 'array');
    }

    #[\Override]
    public function getBlockPrefix(): string
    {
        return 'hive_calculation';
    }
}
