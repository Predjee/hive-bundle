<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Domain\Repository;

use Yiggle\Hive\Submission\Domain\Model\SavedAnswers;

/**
 * @internal
 */
interface SavedAnswersRepositoryInterface
{
    public function find(string $hash): ?SavedAnswers;

    public function add(SavedAnswers $answers): void;

    public function removeExpired(\DateTimeImmutable $now): int;
}
