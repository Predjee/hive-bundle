<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\UserInterface\Webhook\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Form\Application\Admin\GrantedForms;
use Yiggle\Hive\Notification\Application\Webhook\Admin\Message\RotateWebhookSecretMessage;
use Yiggle\Hive\Notification\Application\Webhook\Admin\Message\SendWebhookTestMessage;
use Yiggle\Hive\Notification\Application\Webhook\Admin\WebhookAdminKeys;
use Yiggle\Hive\Notification\Application\Webhook\Admin\WebhookDeliverySummary;
use Yiggle\Hive\Notification\Application\Webhook\Delivery\WebhookDeliveryResult;
use Yiggle\Hive\Notification\Domain\Repository\WebhookAttemptRepositoryInterface;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;

/**
 * @internal The webhook cards on the settings tab: recent deliveries per webhook, test messages and secret rotation. Writes go as
 *           messages over `sulu_message_bus`; POST routes need EDIT on integrations.
 */
final class WebhookIntegrationsAdminController extends AbstractController
{
    public function __construct(
        private readonly WebhookAttemptRepositoryInterface $attempts,
        private readonly GrantedForms $grantedForms,
        private readonly AdminCommands $commands,
    ) {
    }

    #[Route('/admin/api/hive/forms/{id}/webhook-deliveries', name: 'hive_webhook_deliveries', methods: ['GET'])]
    #[RequiresPermission(WebhookAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function deliveries(string $id): JsonResponse
    {
        $form = $this->grantedForms->get($id, WebhookAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW);

        return new JsonResponse([
            'webhooks' => (object) WebhookDeliverySummary::of($this->attempts->latestForForm($form->getUuid())),
        ]);
    }

    #[Route('/admin/api/hive/forms/{id}/webhooks/{webhookId}/test', name: 'hive_webhook_test', methods: ['POST'])]
    #[RequiresPermission(WebhookAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)]
    public function test(string $id, string $webhookId): JsonResponse
    {
        $this->grantedForms->require($id, WebhookAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT);

        $result = $this->commands->write(new SendWebhookTestMessage($id, $webhookId), WebhookDeliveryResult::class);

        return new JsonResponse([
            'succeeded' => $result->isSuccessful(),
            'statusCode' => $result->statusCode,
            'error' => $result->error,
            'refused' => $result->refused,
            'durationMs' => $result->durationMs,
        ]);
    }

    #[Route('/admin/api/hive/forms/{id}/webhooks/{webhookId}/secret', name: 'hive_webhook_rotate_secret', methods: ['POST'])]
    #[RequiresPermission(WebhookAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)]
    public function rotateSecret(string $id, string $webhookId): JsonResponse
    {
        $this->grantedForms->require($id, WebhookAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT);

        return new JsonResponse([
            'secret' => $this->commands->send(new RotateWebhookSecretMessage($id, $webhookId)),
        ]);
    }
}
