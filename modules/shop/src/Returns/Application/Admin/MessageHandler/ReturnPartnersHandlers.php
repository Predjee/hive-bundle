<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Ordering\Application\Refund\RefundNotPossible;
use Yiggle\Hive\Returns\Application\Admin\Message\MakeReturnLabelMessage;
use Yiggle\Hive\Returns\Application\Admin\Message\RefundReturnMessage;
use Yiggle\Hive\Returns\Application\Admin\ReturnRefund;
use Yiggle\Hive\Returns\Application\ReturnLabels;
use Yiggle\Hive\Returns\Domain\Repository\ReturnRepositoryInterface;
use Yiggle\Hive\Returns\Domain\ReturnRefused;

/**
 * @internal
 */
final readonly class ReturnPartnersHandlers
{
    public function __construct(
        private ReturnRepositoryInterface $repository,
        private ReturnLabels $labels,
        private ReturnRefund $refund,
    ) {
    }

    /**
     * @throws ReturnRefused
     */
    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function label(MakeReturnLabelMessage $message): void
    {
        $this->labels->make($this->repository->get($message->id));
    }

    /**
     * @return bool whether the money is back already
     *
     * @throws RefundNotPossible
     */
    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function refund(RefundReturnMessage $message): bool
    {
        return $this->refund->send($this->repository->get($message->id), $message->with);
    }
}
