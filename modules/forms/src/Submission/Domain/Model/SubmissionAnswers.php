<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Domain\Model;

use Doctrine\ORM\Mapping as ORM;

/**
 * What was answered, with the text the inbox searches and the chosen options it filters on. The reference stays
 * searchable, also when no answers are left.
 *
 * @internal
 */
#[ORM\Embeddable]
final class SubmissionAnswers
{
    /**
     * @param array<string, mixed> $data
     */
    private function __construct(
        #[ORM\Column(name: 'data', type: 'json')]
        private array $data,
        #[ORM\Column(name: 'search_text', type: 'text')]
        private string $searchText,
        // @phpstan-ignore property.onlyWritten (only the inbox's answer filter reads it, in its query)
        #[ORM\Column(name: 'answer_keys', type: 'text')]
        private string $answerKeys,
    ) {
    }

    public static function none(string $reference): self
    {
        return new self([], SearchText::of($reference)->value, AnswerKeys::none()->value);
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function recorded(string $reference, array $data, SearchText $searchText, AnswerKeys $answerKeys): self
    {
        return new self($data, SearchText::of($reference)->and($searchText)->value, $answerKeys->value);
    }

    /**
     * @return array<string, mixed>
     */
    public function data(): array
    {
        return $this->data;
    }

    /**
     * A name is unique in a form, also over its steps.
     */
    public function to(string $question): mixed
    {
        return array_find($this->data, static fn (mixed $step): bool => \is_array($step) && isset($step[$question]))[$question] ?? null;
    }

    public function searchText(): string
    {
        return $this->searchText;
    }
}
