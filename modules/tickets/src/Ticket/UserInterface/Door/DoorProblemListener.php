<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\UserInterface\Door;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Shared\Domain\Refusal\MissingRecordInterface;
use Yiggle\Hive\Shared\Domain\Refusal\RefusedChangeInterface;

/**
 * A phone gets an answer it can show, never a page. Before the error listener: a refused phone is no error to log.
 *
 * @internal
 */
#[AsEventListener(event: ExceptionEvent::class, priority: 8)]
final readonly class DoorProblemListener
{
    public function __construct(
        private TranslatorInterface $translator,
    ) {
    }

    public function __invoke(ExceptionEvent $event): void
    {
        $problem = $event->getThrowable();
        $status = match (true) {
            ! $event->getRequest()->attributes->has(DoorRoute::ATTRIBUTE) => null,
            $problem instanceof RefusedChangeInterface => Response::HTTP_UNPROCESSABLE_ENTITY,
            $problem instanceof MissingRecordInterface => Response::HTTP_NOT_FOUND,
            $problem instanceof HttpExceptionInterface => $problem->getStatusCode(),
            default => null,
        };
        if ($status !== null) {
            $event->setResponse(new JsonResponse([
                'message' => $problem instanceof RefusedChangeInterface ? $this->translator->trans($problem->getMessage(), $problem->parameters(), 'admin', $event->getRequest()->getLocale()) : '',
            ], $status));
        }
    }
}
