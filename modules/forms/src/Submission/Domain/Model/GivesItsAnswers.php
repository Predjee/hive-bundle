<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Domain\Model;

/**
 * What was answered, for {@see Submission}.
 *
 * @internal
 */
trait GivesItsAnswers
{
    /**
     * @return array<string, mixed>
     */
    public function getData(): array
    {
        return $this->answers->data();
    }

    public function getAnswer(string $question): mixed
    {
        return $this->answers->to($question);
    }
}
