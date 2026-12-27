<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Returns\Application\Admin\Message\EndReturnMessage;
use Yiggle\Hive\Returns\Application\Admin\Message\ReceiveReturnMessage;
use Yiggle\Hive\Returns\Application\Admin\Message\RegisterReturnMessage;
use Yiggle\Hive\Returns\Application\AnnouncedReturn;
use Yiggle\Hive\Returns\Application\CustomerOrders;
use Yiggle\Hive\Returns\Application\GoodsIn;
use Yiggle\Hive\Returns\Application\MoneyBack;
use Yiggle\Hive\Returns\Application\Returns;
use Yiggle\Hive\Returns\Domain\Model\CustomerReturn;
use Yiggle\Hive\Returns\Domain\Repository\ReturnRepositoryInterface;
use Yiggle\Hive\Returns\Domain\ReturnOrigin;
use Yiggle\Hive\Returns\Domain\ReturnRefused;
use Yiggle\Hive\Returns\Domain\ReturnState;

/**
 * @internal
 */
final readonly class ReturnHandlers
{
    public function __construct(
        private ReturnRepositoryInterface $repository,
        private Returns $returns,
        private GoodsIn $goods,
        private MoneyBack $money,
        private CustomerOrders $orders,
    ) {
    }

    /**
     * @throws ReturnRefused
     */
    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function register(RegisterReturnMessage $message): CustomerReturn
    {
        $order = $this->orders->of($message->submissionUuid) ?? throw ReturnRefused::nothingChosen();

        return $this->returns->announce($order, new AnnouncedReturn($message->units, ReturnOrigin::Editor, $message->reason, tellCustomer: $message->tellCustomer));
    }

    /**
     * @throws ReturnRefused
     */
    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function receive(ReceiveReturnMessage $message): void
    {
        $this->goods->receive($this->repository->get($message->id), $message->received, $message->sellable, $message->tellCustomer);
    }

    /**
     * @throws ReturnRefused
     */
    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function end(EndReturnMessage $message): void
    {
        $return = $this->repository->get($message->id);
        $message->state === ReturnState::Settled ? $this->money->settle($return) : $this->returns->end($return, $message->state);
    }
}
