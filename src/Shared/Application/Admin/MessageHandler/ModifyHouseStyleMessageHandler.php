<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Shared\Application\Admin\Brand\HouseStyleFields;
use Yiggle\Hive\Shared\Application\Admin\Brand\InvalidHouseStyle;
use Yiggle\Hive\Shared\Application\Admin\Brand\Message\ModifyHouseStyleMessage;
use Yiggle\Hive\Shared\Domain\Brand\HouseStyle;
use Yiggle\Hive\Shared\Domain\Brand\HouseStyleRepositoryInterface;

/**
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class ModifyHouseStyleMessageHandler
{
    public function __construct(
        private HouseStyleRepositoryInterface $repository,
        private HouseStyleFields $fields,
    ) {
    }

    /**
     * @throws InvalidHouseStyle
     */
    public function __invoke(ModifyHouseStyleMessage $message): HouseStyle
    {
        $overrides = $this->fields->overrides($message->data);
        $houseStyle = $this->repository->find();
        if ($houseStyle === null) {
            $houseStyle = new HouseStyle();
            $this->repository->add($houseStyle);
        }
        $houseStyle->restyle($overrides);

        return $houseStyle;
    }
}
