<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Controller\Admin;

use Sulu\Messenger\Infrastructure\Symfony\Messenger\FlushMiddleware\EnableFlushStamp;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use Yiggle\Hive\Catalog\Application\Admin\CatalogItemNotFound;
use Yiggle\Hive\Catalog\Application\Admin\RejectedCatalogChange;
use Yiggle\Hive\Catalog\Domain\AttributeType\InvalidAttributeInput;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Shared\Application\Check\HandlesSynchronously;

/**
 * Sends a change over sulu_message_bus; a refused change answers the admin's 422.
 *
 * @internal
 */
final class CatalogAdminWriter
{
    use HandlesSynchronously;

    public function __construct(
        #[Autowire(service: 'sulu_message_bus')]
        MessageBusInterface $messageBus,
    ) {
        $this->messageBus = $messageBus;
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $result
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

    public function remove(object $message): void
    {
        $this->send($message);
    }

    private function send(object $message): mixed
    {
        try {
            return $this->handleSynchronously(new Envelope($message, [new EnableFlushStamp()]));
        } catch (CatalogItemNotFound) {
            throw new NotFoundHttpException();
        } catch (CatalogRuleViolation|InvalidAttributeInput $refusal) {
            throw RejectedCatalogChange::of($refusal);
        }
    }
}
