<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Infrastructure\Mail\Sulu\Admin;

use Symfony\Component\HttpFoundation\RequestStack;
use Yiggle\Hive\Form\Domain\FieldType\EmailAnswerInterface;
use Yiggle\Hive\Form\Domain\FieldType\FieldTypeRegistryInterface;
use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Repository\FormRepositoryInterface;

/**
 * @internal
 */
final readonly class EmailFieldProvider
{
    public function __construct(
        private FormRepositoryInterface $repository,
        private RequestStack $requestStack,
        private FieldTypeRegistryInterface $fieldTypes,
    ) {
    }

    /**
     * @return array<int<0, max>, array<string, string>>
     */
    public function getValues(): array
    {
        $id = $this->requestStack->getMainRequest()?->query->get('id');
        $form = $id ? $this->repository->findByUuid((string) $id) : null;
        if ($form === null) {
            return [];
        }

        $choices = [];
        foreach ($form->getSteps() as $step) {
            foreach ($step->getStepFields() as $stepField) {
                $choices = [...$choices, ...$this->choice($stepField->getField())];
            }
        }

        return $choices;
    }

    /**
     * @return list<array{name: string, title: string}> the field, when it asks for an e-mail address
     */
    private function choice(Field $field): array
    {
        if (! $this->asksEmail($field)) {
            return [];
        }

        return [[
            'name' => $field->getName(),
            'title' => \sprintf('%s (%s)', $field->getLabel() ?: $field->getName(), $field->getName()),
        ]];
    }

    private function asksEmail(Field $field): bool
    {
        return $this->fieldTypes->has($field->getType()) && $this->fieldTypes->get($field->getType()) instanceof EmailAnswerInterface;
    }
}
