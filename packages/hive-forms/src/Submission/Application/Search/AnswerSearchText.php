<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Search;

use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Domain\Definition\FormDefinition;
use Yiggle\Hive\Form\Domain\FieldType\FieldTypeRegistryInterface;
use Yiggle\Hive\Form\Domain\FieldType\FieldValueKind;
use Yiggle\Hive\Form\Domain\FieldType\FileAnswerInterface;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Submission\Application\FieldValue\DateAnswer;
use Yiggle\Hive\Submission\Application\FieldValue\FieldValueMapper;
use Yiggle\Hive\Submission\Domain\Answer\Answer;
use Yiggle\Hive\Submission\Domain\Answer\Answers;
use Yiggle\Hive\Submission\Domain\Model\SearchText;

/**
 * Files are left out, so a file name does not make a person findable.
 *
 * @internal
 */
final readonly class AnswerSearchText
{
    public function __construct(
        private FieldValueMapper $values,
        private FieldTypeRegistryInterface $fieldTypes,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * @param array<string, mixed> $data answers by step uuid and field name, as stored
     */
    public function of(FormDefinition $definition, array $data): SearchText
    {
        $texts = [];
        foreach (Answers::of($definition, $data, $this->fieldTypes->takesAnswers(...)) as $answer) {
            if ($answer->isGiven() && ! $this->isFile($answer->field->type)) {
                array_push($texts, ...$this->texts($this->readable($answer)));
            }
        }

        return SearchText::of(...$texts);
    }

    private function isFile(string $type): bool
    {
        return $this->fieldTypes->has($type) && $this->fieldTypes->get($type) instanceof FileAnswerInterface;
    }

    private function readable(Answer $answer): mixed
    {
        // A number reads as typed; the mapper would read 0 and 1 as no and yes.
        return match ($this->fieldTypes->has($answer->field->type) ? $this->fieldTypes->get($answer->field->type)->getValueKind() : null) {
            FieldValueKind::Number => $answer->value,
            FieldValueKind::Date => DateAnswer::fromStored($answer->value) ?? $this->values->mapAnswer($answer),
            default => $this->values->mapAnswer($answer),
        };
    }

    /**
     * Only the answers are searched; a date in every way someone may type it.
     *
     * @return list<string>
     */
    private function texts(mixed $value): array
    {
        return match (true) {
            \is_array($value) && \array_key_exists('value', $value) && \array_key_exists('label', $value) => $this->texts($value['value']),
            \is_array($value) => array_merge(...array_map($this->texts(...), array_values($value))),
            $value instanceof \DateTimeInterface => [$value->format('d-m-Y'), $value->format('Y-m-d'), SiteClock::dayText($value, $this->translator->getLocale())],
            $value instanceof TranslatableInterface => [$value->trans($this->translator)],
            \is_bool($value) => [],
            \is_scalar($value), $value instanceof \Stringable => [(string) $value],
            default => [],
        };
    }
}
