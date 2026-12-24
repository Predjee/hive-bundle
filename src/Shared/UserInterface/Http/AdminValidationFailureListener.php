<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\UserInterface\Http;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\Validator\ConstraintViolationInterface;
use Symfony\Component\Validator\Exception\ValidationFailedException;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Admin input mapped with `#[MapRequestPayload]` that fails validation answers in the shape every Yiggle Hive screen
 * reads: the first problem as `message`, `detail` and `property`, and all of them under `errors`. A constraint names
 * an `admin` translation key; Symfony's own messages, such as a value of the wrong type, read as one plain sentence.
 *
 * @internal
 */
#[AsEventListener(event: ExceptionEvent::class)]
final readonly class AdminValidationFailureListener
{
    public const string PATH = '/admin/api/hive/';

    private const string KEY_PREFIX = 'yiggle_hive.';

    private const string INVALID = 'yiggle_hive.validation.invalid';

    public function __construct(
        private TranslatorInterface $translator,
    ) {
    }

    public function __invoke(ExceptionEvent $event): void
    {
        $failure = $event->getThrowable()->getPrevious();
        if (! $failure instanceof ValidationFailedException || ! str_starts_with($event->getRequest()->getPathInfo(), self::PATH)) {
            return;
        }

        $locale = $event->getRequest()->getLocale();
        $errors = [];
        foreach ($failure->getViolations() as $violation) {
            $errors[] = [
                'property' => $violation->getPropertyPath(),
                'message' => $this->message($violation, $locale),
            ];
        }
        $first = $errors[0] ?? [
            'property' => '',
            'message' => $this->translator->trans(self::INVALID, [], 'admin', $locale),
        ];

        $event->setResponse(new JsonResponse([
            'message' => $first['message'],
            'detail' => $first['message'],
            'property' => $first['property'],
            'errors' => $errors,
        ], Response::HTTP_UNPROCESSABLE_ENTITY));
    }

    private function message(ConstraintViolationInterface $violation, string $locale): string
    {
        $template = $violation->getMessageTemplate();
        $key = str_starts_with($template, self::KEY_PREFIX) ? $template : self::INVALID;

        return $this->translator->trans($key, $violation->getParameters(), 'admin', $locale);
    }
}
