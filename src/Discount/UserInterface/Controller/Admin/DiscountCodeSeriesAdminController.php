<?php

declare(strict_types=1);

namespace Yiggle\Hive\Discount\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Messenger\Infrastructure\Symfony\Messenger\FlushMiddleware\EnableFlushStamp;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Discount\Application\Admin\DiscountAdminKeys;
use Yiggle\Hive\Discount\Application\Admin\DiscountCodeSeriesNotFound;
use Yiggle\Hive\Discount\Application\Admin\Input\DiscountCodeSeriesInput;
use Yiggle\Hive\Discount\Application\Admin\Input\DiscountTermsInput;
use Yiggle\Hive\Discount\Application\Admin\Message\CreateDiscountCodeSeriesMessage;
use Yiggle\Hive\Discount\Application\Admin\Message\ModifyDiscountCodeSeriesMessage;
use Yiggle\Hive\Discount\Application\Admin\Message\RemoveDiscountCodeSeriesMessage;
use Yiggle\Hive\Discount\Domain\Model\DiscountCodeSeries;
use Yiggle\Hive\Discount\Domain\Model\DiscountType;
use Yiggle\Hive\Discount\Domain\Repository\DiscountCodeRepositoryInterface;
use Yiggle\Hive\Discount\Domain\Repository\DiscountCodeSeriesRepositoryInterface;
use Yiggle\Hive\Discount\UserInterface\DiscountCodeUsage;
use Yiggle\Hive\Payment\Application\Admin\PaymentAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\Application\Check\HandlesSynchronously;

/**
 * @internal Series of single-use discount codes in the Sulu admin, guarded by the payment permission like single codes:
 *           reads need view, writes edit, on every form a series is limited to as well. Writes go as
 *           messages over `sulu_message_bus`.
 */
final class DiscountCodeSeriesAdminController extends AbstractController
{
    use HandlesSynchronously;

    private const int DEFAULT_LIMIT = 20;

    private const int MAX_LIMIT = 100;

    public function __construct(
        private readonly DiscountCodeSeriesRepositoryInterface $series,
        private readonly DiscountCodeRepositoryInterface $codes,
        private readonly TranslatorInterface $translator,
        #[Autowire(service: 'sulu_message_bus')]
        MessageBusInterface $messageBus,
        private readonly DiscountFormAccess $formAccess,
    ) {
        $this->messageBus = $messageBus;
    }

    #[Route('/admin/api/hive/discount-code-series', name: 'hive_discount_code_series_list', methods: ['GET'])]
    #[RequiresPermission(PaymentAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function list(Request $request): JsonResponse
    {
        $page = max(1, $request->query->getInt('page', 1));
        $limit = min(self::MAX_LIMIT, max(1, $request->query->getInt('limit', self::DEFAULT_LIMIT)));
        $search = trim($request->query->getString('search'));
        $result = $this->series->findPage($page, $limit, $search !== '' ? $search : null, $this->formAccess->deniedForms(PermissionTypes::VIEW));
        $usage = $this->codes->usageBySeries(array_map(static fn (DiscountCodeSeries $series): string => $series->getUuid(), $result['items']));

        return new JsonResponse([
            '_embedded' => [
                DiscountAdminKeys::RESOURCE_KEY_DISCOUNT_SERIES => array_map(fn (DiscountCodeSeries $series): array => $this->row($series, $usage[$series->getUuid()] ?? null, $request->getLocale()), $result['items']),
            ],
            'total' => $result['total'],
            'page' => $page,
            'pages' => max(1, (int) ceil($result['total'] / $limit)),
            'limit' => $limit,
        ]);
    }

    #[Route('/admin/api/hive/discount-code-series/{id}', name: 'hive_discount_code_series_detail', methods: ['GET'])]
    #[RequiresPermission(PaymentAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function detail(string $id, Request $request): JsonResponse
    {

        return new JsonResponse($this->serialize($this->find($id, PermissionTypes::VIEW), $request->getLocale()));
    }

    #[Route('/admin/api/hive/discount-code-series', name: 'hive_discount_code_series_create', methods: ['POST'])]
    #[RequiresPermission(PaymentAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)]
    public function create(#[MapRequestPayload] DiscountCodeSeriesInput $input, #[MapRequestPayload] DiscountTermsInput $terms, Request $request): JsonResponse
    {
        $this->formAccess->require($terms->forms(), PermissionTypes::EDIT);
        $series = $this->write(new CreateDiscountCodeSeriesMessage($input, $terms));

        return new JsonResponse($this->serialize($series, $request->getLocale()), Response::HTTP_CREATED);
    }

    #[Route('/admin/api/hive/discount-code-series/{id}', name: 'hive_discount_code_series_update', methods: ['PUT'])]
    #[RequiresPermission(PaymentAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)]
    public function update(string $id, #[MapRequestPayload] DiscountCodeSeriesInput $input, #[MapRequestPayload] DiscountTermsInput $terms, Request $request): JsonResponse
    {
        $this->find($id, PermissionTypes::EDIT);
        $this->formAccess->require($terms->forms(), PermissionTypes::EDIT);
        $series = $this->write(new ModifyDiscountCodeSeriesMessage($id, $input, $terms));

        return new JsonResponse($this->serialize($series, $request->getLocale()));
    }

    #[Route('/admin/api/hive/discount-code-series/{id}', name: 'hive_discount_code_series_delete', methods: ['DELETE'])]
    #[RequiresPermission(PaymentAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)]
    public function delete(string $id): JsonResponse
    {
        $this->find($id, PermissionTypes::EDIT);

        try {
            $this->handleSynchronously(new Envelope(new RemoveDiscountCodeSeriesMessage($id), [new EnableFlushStamp()]));
        } catch (DiscountCodeSeriesNotFound) {
            throw new NotFoundHttpException();
        }

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    private function find(string $id, string $permission): DiscountCodeSeries
    {
        $series = $this->series->findByUuid($id) ?? throw new NotFoundHttpException();
        $this->formAccess->require($series->getForms(), $permission);

        return $series;
    }

    /**
     * Sulu's middleware rethrows handler exceptions unwrapped and flushes once the handler succeeded.
     */
    private function write(CreateDiscountCodeSeriesMessage|ModifyDiscountCodeSeriesMessage $message): DiscountCodeSeries
    {
        try {
            $series = $this->handleSynchronously(new Envelope($message, [new EnableFlushStamp()]));
        } catch (DiscountCodeSeriesNotFound) {
            throw new NotFoundHttpException();
        }
        if (! $series instanceof DiscountCodeSeries) {
            throw new \LogicException(\sprintf('"%s" must be handled synchronously and return the series.', $message::class));
        }

        return $series;
    }

    /**
     * @return array<string, mixed>
     */
    private function serialize(DiscountCodeSeries $series, string $locale): array
    {
        $usage = $this->codes->usageBySeries([$series->getUuid()])[$series->getUuid()] ?? null;

        return [
            'id' => $series->getUuid(),
            'name' => $series->getName(),
            'type' => $series->getType()->value,
            'value' => $series->getType() === DiscountType::Percentage ? (string) $series->getValue() : number_format($series->getValue() / 100, 2, '.', ''),
            ...DiscountConditionFields::of($series->getConditions()),
            'validFrom' => $series->getValidFrom()?->format('Y-m-d\TH:i:s'),
            'validUntil' => $series->getValidUntil()?->format('Y-m-d\TH:i:s'),
            'forms' => $series->getForms(),
            'active' => $series->isActive(),
            'prefix' => $series->getPrefix(),
            'codeLength' => $series->getCodeLength(),
            'usage' => $this->usageLabel($usage, $locale),
            'addCodes' => null,
        ];
    }

    /**
     * @param array{total: int, used: int}|null $usage
     * @return array<string, mixed>
     */
    private function row(DiscountCodeSeries $series, ?array $usage, string $locale): array
    {
        $total = $usage['total'] ?? 0;
        $used = $usage['used'] ?? 0;

        return [
            'id' => $series->getUuid(),
            'name' => $series->getName(),
            'discount' => DiscountCodeUsage::discountLabel($series->getType(), $series->getValue(), $locale),
            'validUntil' => $series->getValidUntil()?->format(\DATE_ATOM),
            'codes' => $total,
            'used' => $used,
            'left' => $total - $used,
            'active' => $series->isActive(),
        ];
    }

    /**
     * @param array{total: int, used: int}|null $usage
     */
    private function usageLabel(?array $usage, string $locale): string
    {
        $total = $usage['total'] ?? 0;
        $used = $usage['used'] ?? 0;

        return $this->translator->trans('yiggle_hive.commerce.discount_series.usage_summary', [
            '{total}' => $total,
            '{used}' => $used,
            '{left}' => $total - $used,
        ], 'admin', $locale);
    }
}
