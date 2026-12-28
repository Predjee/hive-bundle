<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Answers;

use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Submission\Domain\Model\AnswerNotCorrected;

/**
 * One answer somebody typed, and where it is stored.
 *
 * @internal
 */
final readonly class TypedAnswer
{
    public const array TYPES = [CoreFieldType::TEXT, CoreFieldType::TEXTAREA, CoreFieldType::EMAIL, CoreFieldType::TEL];

    private const int MAX_LENGTH = 1_000;

    private const int MAX_LONG_LENGTH = 10_000;

    /**
     * @param non-empty-list<string|int> $path step, field, and in a repeatable group the row and its field
     */
    public function __construct(
        public array $path,
        public string $label,
        public string $type,
        public bool $required,
        public string $value,
    ) {
    }

    public function key(): string
    {
        return implode('::', $this->path);
    }

    /**
     * @return string|null what to store
     *
     * @throws AnswerNotCorrected
     */
    public function corrected(string $entered): ?string
    {
        $text = trim($entered);
        if ($text === '') {
            return $this->required ? throw AnswerNotCorrected::empty($this->label) : null;
        }
        if ($this->type === CoreFieldType::EMAIL && filter_var($text, \FILTER_VALIDATE_EMAIL) === false) {
            throw AnswerNotCorrected::noEmail($this->label);
        }

        return mb_strlen($text) > ($this->type === CoreFieldType::TEXTAREA ? self::MAX_LONG_LENGTH : self::MAX_LENGTH) ? throw AnswerNotCorrected::tooLong($this->label) : $text;
    }
}
