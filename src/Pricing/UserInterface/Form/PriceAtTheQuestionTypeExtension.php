<?php

declare(strict_types=1);

namespace Yiggle\Hive\Pricing\UserInterface\Form;

use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Yiggle\Hive\Form\Application\Locale\FormLocaleInterface;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Payment\Domain\Repository\FormPaymentSettingsRepositoryInterface;
use Yiggle\Hive\Shared\Domain\Money\Currency;
use Yiggle\Hive\Submission\UserInterface\Form\Type\DynamicStepType;

/**
 * Shows what an answer costs where it is given, for the questions an editor chose that for.
 *
 * @internal
 */
final class PriceAtTheQuestionTypeExtension extends AbstractTypeExtension
{
    public function __construct(
        private readonly FormPaymentSettingsRepositoryInterface $settings,
        private readonly FormLocaleInterface $locale,
        private readonly PricedLabels $labels,
    ) {
    }

    #[\Override]
    public static function getExtendedTypes(): iterable
    {
        return [DynamicStepType::class];
    }

    #[\Override]
    public function finishView(FormView $view, FormInterface $form, array $options): void
    {
        $step = $options['step'] ?? null;
        if (! $step instanceof Step) {
            return;
        }
        $currency = Currency::of($this->settings->settingsFor($step->getForm())->getCurrency());
        $locale = $this->locale->of($step->getForm());
        foreach ($step->getStepFields() as $stepField) {
            $field = $stepField->getField();
            $question = $view->children[$field->getName()] ?? null;
            if ($question !== null) {
                $this->labels->add($question, [
                    ...$field->getConfig(),
                    'type' => $field->getType(),
                ], $currency, $locale);
            }
        }
    }
}
