<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\UserInterface\Controller\Admin;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Shared\Application\Money\MoneyFormatter;

/**
 * The sentences the money dialogs show, in the editor's language.
 *
 * @internal
 */
final readonly class AdminAnswers
{
    private const string DOMAIN = 'admin';

    public function __construct(
        private TranslatorInterface $translator,
        private MoneyFormatter $money,
    ) {
    }

    /**
     * @param array<string, string> $parameters
     */
    public function message(string $key, array $parameters, string $locale): JsonResponse
    {
        return new JsonResponse([
            'message' => $this->trans($key, $parameters, $locale),
        ]);
    }

    /**
     * @param array<string, string> $parameters
     */
    public function trans(string $key, array $parameters, string $locale): string
    {
        return $this->translator->trans($key, $parameters, self::DOMAIN, $locale);
    }

    /**
     * The reason is a translation key.
     */
    public function refused(string $reason, string $locale): JsonResponse
    {
        return new JsonResponse([
            'message' => $this->trans($reason, [], $locale),
        ], Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    public static function badRequest(string $message): JsonResponse
    {
        return new JsonResponse([
            'message' => $message,
        ], Response::HTTP_BAD_REQUEST);
    }

    public function amount(int $minor, string $currency, string $locale): string
    {
        return $this->money->format($minor, $currency, $locale);
    }

    /**
     * The settings screen points the editor to the property that is wrong.
     */
    public function invalidSetting(string $reason, string $property, string $locale): JsonResponse
    {
        $message = $this->trans($reason, [], $locale);

        return new JsonResponse([
            'message' => $message,
            'detail' => $message,
            'property' => $property,
        ], Response::HTTP_UNPROCESSABLE_ENTITY);
    }
}
