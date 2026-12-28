<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Domain\Model;

use Yiggle\Hive\Shared\Domain\Refusal\RefusedChangeInterface;

/**
 * @internal
 */
final class AnswerNotCorrected extends \DomainException implements RefusedChangeInterface
{
    private function __construct(
        string $reason,
        private readonly string $question,
    ) {
        parent::__construct('yiggle_hive.submission.inbox.correct.' . $reason);
    }

    public static function empty(string $question): self
    {
        return new self('empty', $question);
    }

    public static function noEmail(string $question): self
    {
        return new self('no_email', $question);
    }

    public static function tooLong(string $question): self
    {
        return new self('too_long', $question);
    }

    #[\Override]
    public function property(): string
    {
        return '';
    }

    #[\Override]
    public function parameters(): array
    {
        return [
            '{question}' => $this->question,
        ];
    }
}
