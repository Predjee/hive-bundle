<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Yiggle\Hive\Form\Application\Admin\CopyFormInput;
use Yiggle\Hive\Form\Application\Admin\FormAdminPermissions;
use Yiggle\Hive\Form\Application\Admin\FormAggregateInput;
use Yiggle\Hive\Form\Application\Admin\GrantedForms;
use Yiggle\Hive\Form\Application\Admin\Message\CreateFormMessage;
use Yiggle\Hive\Form\Application\Kind\FormKindRegistry;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\UserInterface\Admin\Resource\FormCopy;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;

/**
 * Duplicate: a draft with the same questions and settings, for next year's event.
 *
 * @internal
 */
#[AsController]
final readonly class CopyFormAdminController
{
    public function __construct(
        private GrantedForms $forms,
        private FormKindRegistry $kinds,
        private FormCopy $copy,
        private DenormalizerInterface $denormalizer,
        private AdminCommands $commands,
    ) {
    }

    #[Route('/admin/api/hive/forms/{id}/copy', name: 'hive_forms_copy', methods: ['POST'])]
    #[RequiresPermission(FormAdminPermissions::SECURITY_CONTEXT, PermissionTypes::ADD)]
    public function __invoke(string $id, #[MapRequestPayload] CopyFormInput $input): JsonResponse
    {
        $form = $this->forms->get($id, FormAdminPermissions::SECURITY_CONTEXT, PermissionTypes::VIEW);
        if ($this->kinds->get($form->getKind())->requiredSteps() !== []) {
            throw new UnprocessableEntityHttpException('A form of this kind has steps of its own and starts anew.');
        }
        $payload = $this->copy->of($form, $input->title);
        $aggregate = $this->denormalizer->denormalize($payload, FormAggregateInput::class);
        \assert($aggregate instanceof FormAggregateInput);
        $copy = $this->commands->write(new CreateFormMessage($aggregate, $payload, $form->getKind()), FormInterface::class);

        return new JsonResponse([
            'id' => $copy->getUuid(),
        ], Response::HTTP_CREATED);
    }
}
