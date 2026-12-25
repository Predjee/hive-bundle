<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Admin\Delivery;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Catalog\Application\Admin\CatalogItemNotFound;
use Yiggle\Hive\Shop\Domain\Model\DeliveryMethod;
use Yiggle\Hive\Shop\Domain\Repository\DeliveryMethodRepositoryInterface;

/**
 * @internal
 */
final readonly class DeliveryMethodHandlers
{
    public function __construct(
        private DeliveryMethodRepositoryInterface $methods,
        private DeliveryMethodMapper $mapper,
    ) {
    }

    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function create(CreateDeliveryMethodMessage $message): DeliveryMethod
    {
        $method = $this->mapper->create($message->input, $message->locale);
        $this->methods->add($method);

        return $method;
    }

    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function modify(ModifyDeliveryMethodMessage $message): DeliveryMethod
    {
        $method = $this->get($message->id);
        $this->mapper->apply($method, $message->input, $message->locale);

        return $method;
    }

    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function remove(RemoveDeliveryMethodMessage $message): void
    {
        $this->methods->remove($this->get($message->id));
    }

    private function get(string $id): DeliveryMethod
    {
        return $this->methods->get($id) ?? throw CatalogItemNotFound::of('delivery method', $id);
    }
}
