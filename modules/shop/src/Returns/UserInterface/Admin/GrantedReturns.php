<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\UserInterface\Admin;

use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Yiggle\Hive\Returns\Domain\Model\CustomerReturn;
use Yiggle\Hive\Returns\Domain\Repository\ReturnRepositoryInterface;
use Yiggle\Hive\Returns\Domain\ReturnNotFound;
use Yiggle\Hive\Submission\Application\Admin\GrantedSubmissions;

/**
 * A return belongs to its order, so who may see or change that decides.
 *
 * @internal
 */
final readonly class GrantedReturns
{
    public function __construct(
        private ReturnRepositoryInterface $returns,
        private GrantedSubmissions $submissions,
    ) {
    }

    public function get(string $id, string $permission): CustomerReturn
    {
        try {
            $return = $this->returns->get($id);
        } catch (ReturnNotFound $exception) {
            throw new NotFoundHttpException(previous: $exception);
        }
        $this->submissions->get($return->getSubmissionUuid(), $permission);

        return $return;
    }
}
