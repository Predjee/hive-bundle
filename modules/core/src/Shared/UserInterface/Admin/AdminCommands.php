<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\UserInterface\Admin;

use Sulu\Messenger\Infrastructure\Symfony\Messenger\FlushMiddleware\EnableFlushStamp;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use Yiggle\Hive\Shared\Application\Check\HandlesSynchronously;

/**
 * Sends what an editor asked for over `sulu_message_bus`, which rethrows the handler's exceptions as they are and flushes once it
 * succeeded. A {@see \Yiggle\Hive\Shared\Domain\Refusal\RefusedChangeInterface} or
 * {@see \Yiggle\Hive\Shared\Domain\Refusal\MissingRecordInterface} needs no catching: the admin answers it by itself.
 *
 * @internal
 */
final class AdminCommands
{
    use HandlesSynchronously;

    public function __construct(
        #[Autowire(service: 'sulu_message_bus')]
        MessageBusInterface $messageBus,
    ) {
        $this->messageBus = $messageBus;
    }

    public function send(object $message): mixed
    {
        return $this->handleSynchronously(new Envelope($message, [new EnableFlushStamp()]));
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $result what the handler returns
     *
     * @return T
     */
    public function write(object $message, string $result): object
    {
        $written = $this->send($message);
        if (! $written instanceof $result) {
            throw new \LogicException(\sprintf('"%s" must be handled synchronously and return a %s.', $message::class, $result));
        }

        return $written;
    }
}
