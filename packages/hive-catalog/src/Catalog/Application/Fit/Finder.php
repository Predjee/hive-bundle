<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Fit;

use Yiggle\Hive\Catalog\Application\Website\FilterChoices;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;
use Yiggle\Hive\Shared\Domain\WholeNumber;

/**
 * Asks a visitor which one they have, a question at a time. A question offers only answers that still lead to something, and
 * one with a single answer is not asked.
 *
 * @internal
 */
final readonly class Finder
{
    /**
     * To pick from by name when the questions do not tell them apart.
     */
    private const int MATCHES = 200;

    public function __construct(
        private FitProperties $fits,
        private SubjectsInterface $subjects,
        private FilterChoices $choices,
        private FinderLookups $lookups,
    ) {
    }

    /**
     * @return FinderView|null null when no property with this code says what products fit
     */
    public function view(string $code, FinderRequest $request, string $locale): ?FinderView
    {
        $attribute = $this->fits->all([$code])[$code] ?? null;
        if ($attribute === null) {
            return null;
        }
        $asks = $this->asks($attribute, $locale);
        $lookedUp = $this->lookups->ask($code, $request, $locale);
        $found = $this->subject($attribute, $request->item ?: (string) $this->lookups->productId($lookedUp['found']), $locale);
        if ($found !== null) {
            return new FinderView($code, $asks, found: $found, lookups: $lookedUp['fields']);
        }
        [$steps, $search] = $this->steps($attribute, $request->answers + ($lookedUp['found']->answers ?? []), $locale);
        $matches = self::isOpen($steps) ? [] : $this->subjects->find($search, self::MATCHES);

        return new FinderView($code, $asks, $steps, $matches, \count($matches) === 1 && $steps !== [] ? $matches[0] : null, $lookedUp['fields']);
    }

    /**
     * The product with this id, when products can fit it.
     */
    public function subject(Attribute $attribute, string $id, string $locale): ?Subject
    {
        return $id === '' ? null : $this->subjects->named($this->fits->search($attribute, $locale), [$id], 1)[0] ?? null;
    }

    /**
     * What is looked for: the name of the product types, such as *Car* or *Car / Van*.
     */
    public function asks(Attribute $attribute, string $locale): string
    {
        return implode(' / ', array_map(static fn (ProductType $type): string => $type->getLabels()->in($locale) ?? $type->getLabels()->first(), $this->fits->subjectTypes($attribute)));
    }

    /**
     * @param array<array-key, mixed> $answers by the code of the question
     *
     * @return array{list<FinderStep>, SubjectSearch}
     */
    private function steps(Attribute $attribute, array $answers, string $locale): array
    {
        $search = $this->fits->search($attribute, $locale);
        $steps = [];
        foreach ($this->fits->questions($attribute) as $code => $property) {
            $question = $this->fits->question($property);
            $labels = $this->choices->labels($property, $this->values($property, $question, $search), $locale);
            if (\count($labels) < 2) {
                continue;
            }
            $chosen = self::meant($labels, $answers[$code] ?? null);
            $steps[] = new FinderStep($code, $property->getLabels()->in($locale) ?? $property->getLabels()->first(), $labels, $chosen);
            if ($chosen === null) {
                break;
            }
            $search = $search->with(new FinderAnswer($question, $chosen));
            if (! $this->subjects->areSeveral($search)) {
                break;
            }
        }

        return [$steps, $search];
    }

    /**
     * @return list<string>
     */
    private function values(Attribute $property, FinderQuestion $question, SubjectSearch $search): array
    {
        if (! $question->spans) {
            return $this->subjects->values($search, $question);
        }
        $allowed = static fn (string $end): ?int => WholeNumber::of($property->getSettings()->string($end));

        return NumberSpan::numbers($this->subjects->spans($search, $question), new NumberSpan($allowed('min'), $allowed('max')));
    }

    /**
     * @param list<FinderStep> $steps
     */
    private static function isOpen(array $steps): bool
    {
        return $steps !== [] && $steps[array_key_last($steps)]->chosen === null;
    }

    /**
     * @param array<array-key, string> $labels
     *
     * @return string|null the value sent, or the one with this label
     */
    private static function meant(array $labels, mixed $answer): ?string
    {
        if (! \is_string($answer) || $answer === '') {
            return null;
        }
        $wanted = mb_strtolower($answer);
        $value = isset($labels[$answer]) ? $answer : array_find_key($labels, static fn (string $label, int|string $value): bool => \in_array($wanted, [mb_strtolower($label), mb_strtolower((string) $value)], true));

        return $value === null ? null : (string) $value;
    }
}
