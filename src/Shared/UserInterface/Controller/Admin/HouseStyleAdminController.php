<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Sulu\Messenger\Infrastructure\Symfony\Messenger\FlushMiddleware\EnableFlushStamp;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Shared\Application\Admin\Brand\BrandAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\Brand\HouseStyleFields;
use Yiggle\Hive\Shared\Application\Admin\Brand\HouseStylePreview;
use Yiggle\Hive\Shared\Application\Admin\Brand\InvalidHouseStyle;
use Yiggle\Hive\Shared\Application\Admin\Brand\Message\ModifyHouseStyleMessage;
use Yiggle\Hive\Shared\Application\Check\HandlesSynchronously;
use Yiggle\Hive\Shared\Domain\Brand\HouseStyle;
use Yiggle\Hive\Shared\Domain\Brand\HouseStyleRepositoryInterface;

/**
 * The house style in the Sulu admin, one record with the fixed id `house_style`: reading needs view, saving edit.
 * Writes go as a message over `sulu_message_bus`.
 *
 * @internal
 */
#[AsController]
final class HouseStyleAdminController
{
    use HandlesSynchronously;

    public function __construct(
        private readonly HouseStyleRepositoryInterface $houseStyle,
        private readonly HouseStyleFields $fields,
        private readonly HouseStylePreview $preview,
        private readonly SecurityCheckerInterface $securityChecker,
        private readonly TranslatorInterface $translator,
        #[Autowire(service: 'sulu_message_bus')]
        MessageBusInterface $messageBus,
    ) {
        $this->messageBus = $messageBus;
    }

    #[Route('/admin/api/hive/house-style/{id}', name: 'hive_house_style_detail', methods: ['GET'])]
    public function detail(string $id): JsonResponse
    {
        $this->require($id, PermissionTypes::VIEW);

        return new JsonResponse($this->serialize($this->houseStyle->find()));
    }

    #[Route('/admin/api/hive/house-style/{id}', name: 'hive_house_style_update', methods: ['PUT'])]
    public function update(string $id, Request $request): JsonResponse
    {
        $this->require($id, PermissionTypes::EDIT);

        try {
            $houseStyle = $this->handleSynchronously(new Envelope(new ModifyHouseStyleMessage($request->toArray()), [new EnableFlushStamp()]));
        } catch (InvalidHouseStyle $exception) {
            $message = $this->translator->trans($exception->getMessage(), [], 'admin', $request->getLocale());

            return new JsonResponse([
                'message' => $message,
                'detail' => $message,
                'property' => $exception->property,
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if (! $houseStyle instanceof HouseStyle) {
            throw new \LogicException(\sprintf('"%s" must be handled synchronously and return the house style.', ModifyHouseStyleMessage::class));
        }

        return new JsonResponse($this->serialize($houseStyle));
    }

    private function require(string $id, string $permission): void
    {
        $this->securityChecker->checkPermission(BrandAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW);
        $this->securityChecker->checkPermission(BrandAdminKeys::SECURITY_CONTEXT, $permission);
        if ($id !== HouseStyle::ID) {
            throw new NotFoundHttpException();
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function serialize(?HouseStyle $houseStyle): array
    {
        return [
            'id' => HouseStyle::ID,
            ...$this->fields->read($houseStyle),
            '_preview' => $this->preview->data(),
        ];
    }
}
