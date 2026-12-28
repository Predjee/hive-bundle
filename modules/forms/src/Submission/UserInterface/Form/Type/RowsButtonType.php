<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Form\Type;

use Symfony\Component\Form\Flow\AbstractButtonFlowType;
use Symfony\Component\Form\Flow\ButtonFlowInterface;
use Symfony\Component\Form\Flow\FormFlowInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Adds or removes a row of a repeatable group for a browser without JavaScript, and stays on the step. The button sends `participants` to
 * add a row to that group and `participants:1` to remove the row with that index.
 *
 * @internal
 */
final class RowsButtonType extends AbstractButtonFlowType
{
    public const string NAME = 'rows';

    #[\Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            // The button gets the data of the navigator, so the answers come from the flow.
            'handler' => static function (mixed $data, ButtonFlowInterface $button, FormFlowInterface $flow): void {
                $answers = $flow->getData();
                $step = $flow->getCursor()->getCurrentStep();
                if (\is_array($answers) && \is_array($answers[$step] ?? null)) {
                    $value = $button->getViewData();
                    $answers[$step] = self::changed($answers[$step], \is_string($value) ? $value : '');
                    $flow->getConfig()->getDataStorage()->save($answers);
                }
            },
            // What is not filled in yet is no mistake while somebody still adds rows.
            'validate' => false,
            'validation_groups' => false,
        ]);
    }

    /**
     * @param array<mixed> $answers
     *
     * @return array<mixed>
     */
    private static function changed(array $answers, string $value): array
    {
        [$group, $row] = [...explode(':', $value, 2), null];
        $rows = $answers[$group] ?? null;
        if (! \is_array($rows)) {
            return $answers;
        }

        if ($row === null) {
            $rows[] = [];
        } else {
            unset($rows[$row]);
        }

        return [
            ...$answers,
            $group => array_values($rows),
        ];
    }
}
