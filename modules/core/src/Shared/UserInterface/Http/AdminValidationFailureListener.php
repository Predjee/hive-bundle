<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\UserInterface\Http;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Validator\ConstraintViolationInterface;
use Symfony\Component\Validator\Exception\ValidationFailedException;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Shared\Application\Admin\Input\InputError;
use Yiggle\Hive\Shared\Application\Admin\Input\RejectedInputInterface;
use Yiggle\Hive\Shared\Domain\Refusal\MissingRecordInterface;
use Yiggle\Hive\Shared\Domain\Refusal\RefusedChangeInterface;

/**
 * Refused admin input, from `#[MapRequestPayload]` validation or a {@see RejectedInputInterface} or
 * {@see RefusedChangeInterface} thrown while handling it,
 * answers in the shape every Yiggle Hive screen reads: the first problem as `message`, `detail` and `property`, and
 * all of them under `errors`. A constraint names an `admin` translation key; Symfony's own messages, such as a value
 * of the wrong type, read as one plain sentence. It runs before the error listener: refused input is no error to log.
 *
 * @internal
 */
#[AsEventListener(event: ExceptionEvent::class, priority: 8)]
final readonly class AdminValidationFailureListener
{
    public const string PATH = '/admin/api/hive/';

    private const string ADMIN_PATH = '/admin/api/';

    private const string KEY_PREFIX = 'yiggle_hive.';

    private const string INVALID = 'yiggle_hive.validation.invalid';

    private const string DOMAIN = 'admin';

    public function __construct(
        private TranslatorInterface $translator,
    ) {
    }

    public function __invoke(ExceptionEvent $event): void
    {
        // Sulu's own screens can ask something of ours too, such as emptying the trash.
        if (! str_starts_with($event->getRequest()->getPathInfo(), $event->getThrowable() instanceof RefusedChangeInterface ? self::ADMIN_PATH : self::PATH)) {
            return;
        }
        if ($event->getThrowable() instanceof MissingRecordInterface) {
            $event->setThrowable(new NotFoundHttpException($event->getThrowable()->getMessage(), $event->getThrowable()));

            return;
        }
        $errors = $this->errors($event->getThrowable(), $event->getRequest()->getLocale());
        if ($errors === null) {
            return;
        }

        $first = $errors[0] ?? [
            'property' => '',
            'message' => $this->translator->trans(self::INVALID, [], self::DOMAIN, $event->getRequest()->getLocale()),
        ];
        $event->setResponse(new JsonResponse([
            'message' => $first['message'],
            'detail' => $first['message'],
            'property' => $first['property'],
            ...(isset($first['location']) ? [
                'location' => $first['location'],
            ] : []),
            'errors' => $errors,
        ], Response::HTTP_UNPROCESSABLE_ENTITY));
    }

    /**
     * @return list<array{property: string, message: string, location?: array<string, string|int|null>}>|null
     */
    private function errors(\Throwable $throwable, string $locale): ?array
    {
        if ($throwable instanceof RejectedInputInterface) {
            return array_map(fn (InputError $error): array => array_filter([
                'property' => $error->property,
                'message' => $this->translator->trans($error->message, $error->parameters, self::DOMAIN, $locale),
                'location' => $error->location,
            ], static fn (mixed $value): bool => $value !== []), $throwable->errors());
        }
        if ($throwable instanceof RefusedChangeInterface) {
            return [[
                'property' => $throwable->property(),
                'message' => $this->translator->trans($throwable->getMessage(), $throwable->parameters(), self::DOMAIN, $locale),
            ]];
        }
        $failure = $throwable->getPrevious();
        if (! $failure instanceof ValidationFailedException) {
            return null;
        }

        $errors = [];
        foreach ($failure->getViolations() as $violation) {
            $errors[] = [
                'property' => $violation->getPropertyPath(),
                'message' => $this->message($violation, $locale),
            ];
        }

        return $errors;
    }

    private function message(ConstraintViolationInterface $violation, string $locale): string
    {
        $template = $violation->getMessageTemplate();
        $key = str_starts_with($template, self::KEY_PREFIX) ? $template : self::INVALID;

        return $this->translator->trans($key, $violation->getParameters(), self::DOMAIN, $locale);
    }
}
