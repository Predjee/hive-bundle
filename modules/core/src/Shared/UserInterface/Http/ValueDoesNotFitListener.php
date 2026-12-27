<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\UserInterface\Http;

use Doctrine\DBAL\Exception\DriverException;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;

/**
 * A number or text longer than its column, or a code another record has, is a mistake of whoever typed it, in every field of the
 * admin. A field with a rule that means something says so itself.
 *
 * @internal
 */
#[AsEventListener(event: ExceptionEvent::class, priority: 9)]
final readonly class ValueDoesNotFitListener
{
    private const string TEXT_TOO_LONG = '22001';

    private const string NUMBER_OUT_OF_RANGE = '22003';

    public function __invoke(ExceptionEvent $event): void
    {
        if (! str_starts_with($event->getRequest()->getPathInfo(), AdminValidationFailureListener::PATH)) {
            return;
        }
        for ($problem = $event->getThrowable(); $problem !== null; $problem = $problem->getPrevious()) {
            if ($problem instanceof DriverException && \in_array($problem->getSQLState(), [self::TEXT_TOO_LONG, self::NUMBER_OUT_OF_RANGE], true)) {
                $event->setThrowable(ValueDoesNotFit::tooLarge($problem));

                return;
            }
            if ($problem instanceof UniqueConstraintViolationException) {
                $event->setThrowable(ValueDoesNotFit::inUse($problem));

                return;
            }
        }
    }
}
