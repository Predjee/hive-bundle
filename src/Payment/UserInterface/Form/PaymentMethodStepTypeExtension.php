<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\UserInterface\Form;

use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Ordering\Domain\Model\OrderPaymentMethod;
use Yiggle\Hive\Payment\Application\PaymentMethodChoice;
use Yiggle\Hive\Submission\UserInterface\Form\Type\DynamicStepType;

/**
 * @internal
 */
final class PaymentMethodStepTypeExtension extends AbstractTypeExtension
{
    private const string LABEL = 'yiggle_hive.commerce.payment_method.';

    public function __construct(
        private readonly PaymentMethodChoice $methods,
    ) {
    }

    #[\Override]
    public static function getExtendedTypes(): iterable
    {
        return [DynamicStepType::class];
    }

    #[\Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $step = $options['step'];
        if (! $step instanceof Step || ! $step->isLast() || ! $this->methods->offersTransfer($step->getForm())) {
            return;
        }

        $everyone = $this->methods->offersTransferToEveryone($step->getForm());
        $choices = [
            self::LABEL . 'online' => OrderPaymentMethod::Online->value,
            self::LABEL . ($everyone ? 'afterwards' : 'offline') => OrderPaymentMethod::Offline->value,
        ];
        $builder->add(PaymentMethodChoice::FIELD, ChoiceType::class, [
            'label' => self::LABEL . 'label',
            'help' => $everyone ? null : self::LABEL . 'help',
            'translation_domain' => 'yiggle_hive',
            'choices' => $choices,
            'expanded' => true,
            'multiple' => false,
            'required' => true,
            'empty_data' => OrderPaymentMethod::Online->value,
            'row_attr' => [
                'class' => 'hive-field',
            ],
            'constraints' => [new Assert\Choice(choices: array_values($choices))],
        ]);
    }
}
