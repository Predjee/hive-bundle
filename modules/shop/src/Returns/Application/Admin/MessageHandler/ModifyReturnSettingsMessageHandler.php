<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Returns\Application\Admin\Message\ModifyReturnSettingsMessage;
use Yiggle\Hive\Returns\Application\Admin\ReturnSettingsFields;
use Yiggle\Hive\Returns\Domain\Model\ReturnSettings;
use Yiggle\Hive\Returns\Domain\Repository\ReturnSettingsRepositoryInterface;

/**
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class ModifyReturnSettingsMessageHandler
{
    public function __construct(
        private ReturnSettingsRepositoryInterface $repository,
        private ReturnSettingsFields $fields,
    ) {
    }

    public function __invoke(ModifyReturnSettingsMessage $message): ReturnSettings
    {
        $settings = $this->repository->get();
        $this->fields->write($settings, $message->values, $message->locale);
        $this->repository->save($settings);

        return $settings;
    }
}
