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
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Invoicing\Application\Admin\Layout\InvoiceLayoutEditorData;
use Yiggle\Hive\Invoicing\Application\Admin\Layout\InvoiceLayoutPreview;
use Yiggle\Hive\Invoicing\Application\Admin\Layout\InvoiceLogoChange;
use Yiggle\Hive\Invoicing\Application\Admin\Layout\InvoicePreviewSource;
use Yiggle\Hive\Invoicing\Application\Admin\Layout\NoInvoiceToPreview;
use Yiggle\Hive\Invoicing\Application\Admin\Message\SaveInvoiceLayoutMessage;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvalidInvoiceLayout;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayoutVersion;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayoutViolation;
use Yiggle\Hive\Invoicing\UserInterface\Http\InvoiceResponse;
use Yiggle\Hive\Invoicing\UserInterface\Http\NoInvoiceToPreviewResponse;
use Yiggle\Hive\Ordering\Application\Admin\OrderingAdminKeys;
use Yiggle\Hive\Shared\Application\Check\HandlesSynchronously;

/**
 * The invoice layout is a shop setting: viewing the shop settings shows it, editing them saves it.
 *
 * @internal
 */
final class InvoiceLayoutAdminController extends AbstractController
{
    use HandlesSynchronously;

    private const string DEFINITION = 'definition';

    private const string LOGO = 'logo';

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
    public function detail(): JsonResponse
    {
        $this->require(PermissionTypes::VIEW);

        return new JsonResponse($this->editorData->of(
            $this->securityChecker->hasPermission(OrderingAdminKeys::SHOP_SETTINGS_SECURITY_CONTEXT, PermissionTypes::EDIT),
        ));
    }

    #[Route('/admin/api/hive/invoice-layout', name: 'hive_invoice_layout_update', methods: ['PUT'])]
    public function update(Request $request): JsonResponse
    {
        $this->require(PermissionTypes::EDIT);

        $data = $request->toArray();
        $user = $this->tokenStorage?->getToken()?->getUser();
        try {
            $version = $this->handleSynchronously(new Envelope(new SaveInvoiceLayoutMessage(
                self::definitionOf($data),
                InvoiceLogoChange::fromRequest($data[self::LOGO] ?? null, \array_key_exists(self::LOGO, $data)),
                $user instanceof UserInterface ? $user->getId() : null,
            ), [new EnableFlushStamp()]));
        } catch (InvalidInvoiceLayout $invalid) {
            return $this->invalid($invalid, $request);
        }
        if (! $version instanceof InvoiceLayoutVersion) {
            throw new \LogicException(\sprintf('"%s" must be handled synchronously and return the version.', SaveInvoiceLayoutMessage::class));
        }

        return new JsonResponse(InvoiceLayoutEditorData::layout($version));
    }

    #[Route('/admin/api/hive/invoice-layout/preview', name: 'hive_invoice_layout_preview', methods: ['POST'])]
    public function preview(Request $request): Response
    {
        $this->require(PermissionTypes::VIEW);

        $data = $request->toArray();
        $locale = \is_string($data['locale'] ?? null) && $data['locale'] !== '' ? $data['locale'] : $request->getLocale();
        $source = \is_string($data['source'] ?? null) ? InvoicePreviewSource::tryFrom($data['source']) : null;
        try {
            $rendered = $this->preview->render(
                self::definitionOf($data),
                InvoiceLogoChange::fromRequest($data[self::LOGO] ?? null, \array_key_exists(self::LOGO, $data)),
                $source ?? InvoicePreviewSource::Sample,
                $locale,
            );
        } catch (InvalidInvoiceLayout $invalid) {
            return $this->invalid($invalid, $request);
        } catch (NoInvoiceToPreview) {
            return NoInvoiceToPreviewResponse::in($this->translator, $request->getLocale());
        }

        return InvoiceResponse::inline($rendered);
    }

    /**
     * @param array<mixed> $data
     *
     * @return array<mixed>
     */
    private static function definitionOf(array $data): array
    {
        return \is_array($data[self::DEFINITION] ?? null) ? $data[self::DEFINITION] : [];
    }

    private function require(string $permission): void
    {
        $this->securityChecker->checkPermission(OrderingAdminKeys::SHOP_SETTINGS_SECURITY_CONTEXT, PermissionTypes::VIEW);
        $this->securityChecker->checkPermission(OrderingAdminKeys::SHOP_SETTINGS_SECURITY_CONTEXT, $permission);
    }

    /**
     * Every reason at once, each with its place in the definition, so the editor shows it next to its field.
     */
    private function invalid(InvalidInvoiceLayout $invalid, Request $request): JsonResponse
    {
        $violations = array_map(
            fn (InvoiceLayoutViolation $violation): array => [
                'path' => $violation->path,
                'message' => $this->translator->trans($violation->message, [], 'admin', $request->getLocale()),
            ],
            $invalid->violations,
        );

        return new JsonResponse([
            'message' => $violations[0]['message'],
            'violations' => $violations,
        ], Response::HTTP_UNPROCESSABLE_ENTITY);
    }
}
