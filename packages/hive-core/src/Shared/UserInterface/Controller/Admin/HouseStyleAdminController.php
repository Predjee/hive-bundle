<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Shared\Application\Admin\Brand\BrandAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\Brand\HouseStyleFields;
use Yiggle\Hive\Shared\Application\Admin\Brand\HouseStylePreview;
use Yiggle\Hive\Shared\Application\Admin\Brand\Message\ModifyHouseStyleMessage;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\Domain\Brand\HouseStyle;
use Yiggle\Hive\Shared\Domain\Brand\HouseStyleRepositoryInterface;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;

/**
 * The house style in the Sulu admin, one record with the fixed id `house_style`: reading needs view, saving edit.
 * Writes go as a message over `sulu_message_bus`.
 *
 * @internal
 */
#[AsController]
final readonly class HouseStyleAdminController
{
    public function __construct(
        private HouseStyleRepositoryInterface $houseStyle,
        private HouseStyleFields $fields,
        private HouseStylePreview $preview,
        private AdminCommands $commands,
    ) {
    }

    #[Route('/admin/api/hive/house-style/{id}', name: 'hive_house_style_detail', methods: ['GET'])]
    #[RequiresPermission(BrandAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function detail(string $id): JsonResponse
    {
        self::assertKnown($id);

        return new JsonResponse($this->serialize($this->houseStyle->find()));
    }

    #[Route('/admin/api/hive/house-style/{id}', name: 'hive_house_style_update', methods: ['PUT'])]
    #[RequiresPermission(BrandAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)]
    public function update(string $id, Request $request): JsonResponse
    {
        self::assertKnown($id);

        return new JsonResponse($this->serialize($this->commands->write(new ModifyHouseStyleMessage($request->toArray()), HouseStyle::class)));
    }

    private static function assertKnown(string $id): void
    {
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
