<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Form\Offer;

use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Yiggle\Hive\Form\Domain\Model\FieldConfig;

/**
 * A choice that shows more of its options than their label. The theme reads `look`, `offers`, `months` and `weekdays`.
 *
 * @internal
 */
final class OfferedChoiceTypeExtension extends AbstractTypeExtension
{
    /**
     * The settings of the question.
     */
    private const string QUESTION = 'hive_question';

    public const array LOOKS = ['cards', 'tiles', 'calendar'];

    public function __construct(
        private readonly Offers $offers,
    ) {
    }

    /**
     * @return array<string, FieldConfig> options of the form type
     */
    public static function show(FieldConfig $question): array
    {
        return [
            self::QUESTION => $question,
        ];
    }

    #[\Override]
    public static function getExtendedTypes(): iterable
    {
        return [ChoiceType::class];
    }

    #[\Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault(self::QUESTION, null);
        $resolver->setAllowedTypes(self::QUESTION, [FieldConfig::class, 'null']);
    }

    #[\Override]
    public function finishView(FormView $view, FormInterface $form, array $options): void
    {
        $question = $options[self::QUESTION];
        if (! $question instanceof FieldConfig) {
            return;
        }
        $offers = $this->offers->of($question);
        $months = $question->string('presentation') === 'calendar' ? $this->offers->months($offers) : [];
        $view->vars['offers'] = $offers;
        $view->vars['months'] = $months;
        $view->vars['weekdays'] = $months === [] ? [] : $this->offers->weekdays();
        // Without days there is no calendar.
        $view->vars['look'] = $question->string('presentation') === 'calendar' && $months === [] ? 'cards' : $question->string('presentation');
    }
}
