<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\UserInterface\Form;

use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Validator\Constraints as Assert;
use Yiggle\Hive\Form\Application\Locale\FormLocaleInterface;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Ordering\Domain\Model\OrderPaymentMethod;
use Yiggle\Hive\Payment\Application\PaymentMethodChoice;
use Yiggle\Hive\Shared\Application\Money\MoneyFormatter;
use Yiggle\Hive\Submission\UserInterface\Form\Type\DynamicStepType;

/**
 * @internal
 */
final class PaymentMethodStepTypeExtension extends AbstractTypeExtension
{
    private const string LABEL = 'yiggle_hive.commerce.payment_method.';

    public function __construct(
        private readonly PaymentMethodChoice $methods,
        private readonly FormLocaleInterface $locale,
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
        $byEditor = $this->methods->isUpToAnEditor($step->getForm());
        $choices = [
            self::LABEL . ($byEditor ? 'mail_a_link' : 'online') => OrderPaymentMethod::Online->value,
            self::LABEL . ($byEditor ? 'outside_the_site' : ($everyone ? 'afterwards' : 'offline')) => OrderPaymentMethod::Offline->value,
        ];
        $builder->add(PaymentMethodChoice::FIELD, ChoiceType::class, [
            'label' => self::LABEL . ($byEditor ? 'label_for_customer' : 'label'),
            ...$this->help($step->getForm(), $everyone),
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
        $builder->get(PaymentMethodChoice::FIELD)->addEventListener(FormEvents::PRE_SET_DATA, self::chooseOnline(...));
    }

    /**
     * What most customers want is chosen already; what somebody chose before stays.
     */
    private static function chooseOnline(FormEvent $event): void
    {
        if ($event->getData() === null) {
            $event->setData(OrderPaymentMethod::Online->value);
        }
    }

    /**
     * Who may, and up to which amount.
     *
     * @return array{help: string|null, help_translation_parameters: array<string, string>}
     */
    private function help(FormInterface $form, bool $everyone): array
    {
        $limit = $this->methods->transferLimit($form);
        $help = $everyone ? null : self::LABEL . 'help';
        if ($limit !== null) {
            $help = self::LABEL . ($everyone ? 'help_limit' : 'help_business_limit');
        }

        return [
            'help' => $help,
            'help_translation_parameters' => $limit === null ? [] : [
                '%limit%' => new MoneyFormatter()->format($limit->minor, $limit->currency, $this->locale->of($form)),
            ],
        ];
    }
}
