<?php

declare(strict_types=1);

namespace Yiggle\Hive\Discount\UserInterface\Form;

use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\Form\FormBuilderInterface;
use Yiggle\Hive\Discount\Application\DiscountResolver;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Submission\UserInterface\Form\Type\DynamicStepType;

/**
 * @internal
 */
final class DiscountCodeStepTypeExtension extends AbstractTypeExtension
{
    public function __construct(
        private readonly DiscountCodeField $discountCodeField,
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
        if (! $step instanceof Step || ! $step->isLast()) {
            return;
        }

        $definition = $this->discountCodeField->definition($step->getForm());
        if ($definition !== null) {
            $builder->add(DiscountResolver::CODE_FIELD, ...$definition);
        }
    }
}
