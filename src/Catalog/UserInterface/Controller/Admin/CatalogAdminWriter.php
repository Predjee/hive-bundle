<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Controller\Admin;

use Sulu\Messenger\Infrastructure\Symfony\Messenger\FlushMiddleware\EnableFlushStamp;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Catalog\Application\Admin\CatalogItemNotFound;
use Yiggle\Hive\Catalog\Domain\AttributeType\InvalidAttributeInput;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Shared\Application\Check\HandlesSynchronously;

/**
 * Sends a change over sulu_message_bus; a refused change becomes a 400 in the editor's language.
 *
 * @internal
 */
final class CatalogAdminWriter
{
    use HandlesSynchronously;

    public function __construct(
        #[Autowire(service: 'sulu_message_bus')]
        MessageBusInterface $messageBus,
        private readonly TranslatorInterface $translator,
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
    public function write(object $message, string $result, string $locale): object
    {
        $written = $this->send($message, $locale);
        if (! $written instanceof $result) {
            throw new \LogicException(\sprintf('"%s" must be handled synchronously and return a %s.', $message::class, $result));
        }

        return $written;
    }

    public function remove(object $message, string $locale): void
    {
        $this->send($message, $locale);
    }

    private function send(object $message, string $locale): mixed
    {
        try {
            return $this->handleSynchronously(new Envelope($message, [new EnableFlushStamp()]));
        } catch (CatalogItemNotFound) {
            throw new NotFoundHttpException();
        } catch (CatalogRuleViolation|InvalidAttributeInput $refusal) {
            throw new BadRequestHttpException($this->translator->trans($refusal->getMessage(), $refusal->parameters, 'admin', $locale), $refusal);
        }
    }
}
