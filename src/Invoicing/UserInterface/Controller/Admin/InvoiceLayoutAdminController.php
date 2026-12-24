<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authentication\UserInterface;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Sulu\Messenger\Infrastructure\Symfony\Messenger\FlushMiddleware\EnableFlushStamp;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Invoicing\Application\Admin\Input\InvoiceLayoutInput;
use Yiggle\Hive\Invoicing\Application\Admin\Input\InvoiceLayoutPreviewInput;
use Yiggle\Hive\Invoicing\Application\Admin\InvoicingAdminKeys;
use Yiggle\Hive\Invoicing\Application\Admin\Layout\InvoiceLayoutEditorData;
use Yiggle\Hive\Invoicing\Application\Admin\Layout\InvoiceLayoutPreview;
use Yiggle\Hive\Invoicing\Application\Admin\Layout\NoInvoiceToPreview;
use Yiggle\Hive\Invoicing\Application\Admin\Layout\RejectedInvoiceLayout;
use Yiggle\Hive\Invoicing\Application\Admin\Message\SaveInvoiceLayoutMessage;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvalidInvoiceLayout;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayoutVersion;
use Yiggle\Hive\Invoicing\UserInterface\Http\InvoicePreviewAccess;
use Yiggle\Hive\Invoicing\UserInterface\Http\InvoiceResponse;
use Yiggle\Hive\Invoicing\UserInterface\Http\NoInvoiceToPreviewResponse;
use Yiggle\Hive\Ordering\Application\Admin\OrderingAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\Application\Check\HandlesSynchronously;

/**
 * The invoice layout is a shop setting: viewing the shop settings shows it, editing them saves it.
 *
 * @internal
 */
final class InvoiceLayoutAdminController extends AbstractController
{
    use HandlesSynchronously;

    public function __construct(
        private readonly InvoiceLayoutEditorData $editorData,
        private readonly InvoiceLayoutPreview $preview,
        private readonly SecurityCheckerInterface $securityChecker,
        private readonly TranslatorInterface $translator,
        #[Autowire(service: 'sulu_message_bus')]
        MessageBusInterface $messageBus,
        private readonly ?TokenStorageInterface $tokenStorage = null,
    ) {
        $this->messageBus = $messageBus;
    }

    #[Route('/admin/api/hive/invoice-layout', name: 'hive_invoice_layout_detail', methods: ['GET'])]
    #[RequiresPermission(OrderingAdminKeys::SHOP_SETTINGS_SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function detail(): JsonResponse
    {

        return new JsonResponse($this->editorData->of(
            $this->securityChecker->hasPermission(OrderingAdminKeys::SHOP_SETTINGS_SECURITY_CONTEXT, PermissionTypes::EDIT),
            $this->securityChecker->hasPermission(InvoicingAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW),
        ));
    }

    #[Route('/admin/api/hive/invoice-layout', name: 'hive_invoice_layout_update', methods: ['PUT'])]
    #[RequiresPermission(OrderingAdminKeys::SHOP_SETTINGS_SECURITY_CONTEXT, PermissionTypes::EDIT)]
    public function update(#[MapRequestPayload] InvoiceLayoutInput $input): JsonResponse
    {
        $user = $this->tokenStorage?->getToken()?->getUser();
        try {
            $version = $this->handleSynchronously(new Envelope(new SaveInvoiceLayoutMessage(
                $input->definition,
                $user instanceof UserInterface ? $user->getId() : null,
            ), [new EnableFlushStamp()]));
        } catch (InvalidInvoiceLayout $invalid) {
            throw RejectedInvoiceLayout::of($invalid);
        }
        if (! $version instanceof InvoiceLayoutVersion) {
            throw new \LogicException(\sprintf('"%s" must be handled synchronously and return the version.', SaveInvoiceLayoutMessage::class));
        }

        return new JsonResponse($this->editorData->layout($version));
    }

    #[Route('/admin/api/hive/invoice-layout/preview', name: 'hive_invoice_layout_preview', methods: ['POST'])]
    #[RequiresPermission(OrderingAdminKeys::SHOP_SETTINGS_SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function preview(#[MapRequestPayload] InvoiceLayoutPreviewInput $input, Request $request): Response
    {
        InvoicePreviewAccess::check($this->securityChecker, $input->source);
        try {
            $rendered = $this->preview->render($input->definition, $input->source, $input->locale($request->getLocale()));
        } catch (InvalidInvoiceLayout $invalid) {
            throw RejectedInvoiceLayout::of($invalid);
        } catch (NoInvoiceToPreview) {
            return NoInvoiceToPreviewResponse::in($this->translator, $request->getLocale());
        }

        return InvoiceResponse::inline($rendered);
    }
}
