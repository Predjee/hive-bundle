<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Shipping;

use Psr\Cache\CacheItemPoolInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Yiggle\Hive\Shop\Domain\ShippingChoice;

/**
 * The shipping services there are, and what they offer. One that gives no answer never holds up the shop.
 *
 * @internal
 */
final readonly class ShippingServices
{
    private const int HOUR = 3600;

    /**
     * @param iterable<ShippingServiceInterface> $services
     */
    public function __construct(
        #[AutowireIterator(ShippingServiceInterface::class)]
        private iterable $services,
        #[Autowire(service: 'cache.app')]
        private CacheItemPoolInterface $cache,
        private LoggerInterface $logger,
    ) {
    }

    public function exist(): bool
    {
        return [...$this->services] !== [];
    }

    public function named(string $name): ?ShippingServiceInterface
    {
        return array_find([...$this->services], static fn (ShippingServiceInterface $service): bool => $service->name() === $name);
    }

    /**
     * @return array<string, ShippingOption> by {@see ShippingChoice::key()}
     */
    public function options(): array
    {
        $options = [];
        foreach ($this->services as $service) {
            foreach ($this->optionsOf($service) as $option) {
                $options[new ShippingChoice($service->name(), $option->code)->key()] = $option;
            }
        }

        return $options;
    }

    /**
     * The ways back, of the services that make labels for them.
     *
     * @return array<string, ShippingOption> by {@see ShippingChoice::key()}
     */
    public function returnOptions(): array
    {
        $options = [];
        foreach ($this->services as $service) {
            foreach ($service instanceof ReturnLabelsInterface ? $this->remembered('returns' . $service->name(), $service->returnOptions(...)) : [] as $option) {
                $options[new ShippingChoice($service->name(), $option->code)->key()] = $option;
            }
        }

        return $options;
    }

    public function chosenForReturn(string $key): ?ShippingChoice
    {
        return self::choiceOf($key, $this->returnOptions()[$key] ?? null);
    }

    /**
     * What an editor chose, null when no service offers it.
     */
    public function chosen(string $key): ?ShippingChoice
    {
        return self::choiceOf($key, $this->options()[$key] ?? null);
    }

    private static function choiceOf(string $key, ?ShippingOption $option): ?ShippingChoice
    {
        return $option === null ? null : new ShippingChoice(substr($key, 0, -\strlen($option->code) - 1), $option->code, $option->toPickupPoint);
    }

    /**
     * The nearest first, and none when the service does not answer.
     *
     * @return list<PickupPoint>
     */
    public function pickupPoints(ShippingChoice $choice, PickupPointSearch $search): array
    {
        $service = $this->named($choice->service);
        if (! $service instanceof PickupPointsInterface) {
            return [];
        }
        $points = $this->remembered('points' . $choice->key() . serialize($search), static fn (): array => $service->pickupPoints($choice->option, $search));
        foreach ($points as $point) {
            // The order is placed later, and says where it goes in words.
            $item = $this->cache->getItem(self::keyOf('point' . $choice->service . $point->id));
            $this->cache->save($item->set($point)->expiresAfter(24 * self::HOUR));
        }

        return $points;
    }

    /**
     * One a visitor saw before.
     */
    public function pickupPoint(ShippingChoice $choice, string $id): ?PickupPoint
    {
        $point = $this->cache->getItem(self::keyOf('point' . $choice->service . $id))->get();

        return $point instanceof PickupPoint ? $point : null;
    }

    /**
     * @return list<ShippingOption>
     */
    private function optionsOf(ShippingServiceInterface $service): array
    {
        return $this->remembered('options' . $service->name(), $service->options(...));
    }

    /**
     * @template T of object
     *
     * @param \Closure(): list<T> $ask
     *
     * @return list<T>
     */
    private function remembered(string $what, \Closure $ask): array
    {
        $item = $this->cache->getItem(self::keyOf($what));
        if ($item->isHit()) {
            /** @var list<T> $known */
            $known = $item->get();

            return $known;
        }
        try {
            $answer = $ask();
        } catch (ShippingFailed $failed) {
            $this->logger->warning('A shipping service does not answer: {reason}', [
                'reason' => $failed->reason(),
                'exception' => $failed,
            ]);

            return [];
        }
        $this->cache->save($item->set($answer)->expiresAfter(self::HOUR));

        return $answer;
    }

    private static function keyOf(string $what): string
    {
        return 'hive_shipping_' . hash('xxh128', $what);
    }
}
