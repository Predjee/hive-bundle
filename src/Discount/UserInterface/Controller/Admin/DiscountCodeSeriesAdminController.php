<?php

declare(strict_types=1);

namespace Yiggle\Hive\Discount\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Discount\Application\Admin\DiscountAdminKeys;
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
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;
use Yiggle\Hive\Shared\UserInterface\Admin\ListAnswer;
use Yiggle\Hive\Shared\UserInterface\Admin\ListQuery;

/**
 * @internal Series of single-use discount codes in the Sulu admin, guarded by the payment permission like single codes:
 *           reads need view, writes edit, on every form a series is limited to as well. Writes go as
 *           messages over `sulu_message_bus`.
 */
final class DiscountCodeSeriesAdminController extends AbstractController
{
    public function __construct(
        private readonly DiscountCodeSeriesRepositoryInterface $series,
        private readonly DiscountCodeRepositoryInterface $codes,
        private readonly TranslatorInterface $translator,
        private readonly AdminCommands $commands,
        private readonly DiscountFormAccess $formAccess,
        private readonly SiteClock $clock,
    ) {
    }

    #[Route('/admin/api/hive/discount-code-series', name: 'hive_discount_code_series_list', methods: ['GET'])]
    #[RequiresPermission(PaymentAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function list(#[MapQueryString] ListQuery $list, Request $request): JsonResponse
    {
        $result = $this->series->findPage($list->page(), $list->limit(), $list->search(), $this->formAccess->deniedForms(PermissionTypes::VIEW));
        $usage = $this->codes->usageBySeries(array_map(static fn (DiscountCodeSeries $series): string => $series->getUuid(), $result['items']));

        return ListAnswer::page(DiscountAdminKeys::RESOURCE_KEY_DISCOUNT_SERIES, array_map(fn (DiscountCodeSeries $series): array => $this->row($series, $usage[$series->getUuid()] ?? null, $request->getLocale()), $result['items']), $result['total'], $list);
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
        $series = $this->commands->write(new CreateDiscountCodeSeriesMessage($input, $terms), DiscountCodeSeries::class);

        return new JsonResponse($this->serialize($series, $request->getLocale()), Response::HTTP_CREATED);
    }

    #[Route('/admin/api/hive/discount-code-series/{id}', name: 'hive_discount_code_series_update', methods: ['PUT'])]
    #[RequiresPermission(PaymentAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)]
    public function update(string $id, #[MapRequestPayload] DiscountCodeSeriesInput $input, #[MapRequestPayload] DiscountTermsInput $terms, Request $request): JsonResponse
    {
        $this->find($id, PermissionTypes::EDIT);
        $this->formAccess->require($terms->forms(), PermissionTypes::EDIT);
        $series = $this->commands->write(new ModifyDiscountCodeSeriesMessage($id, $input, $terms), DiscountCodeSeries::class);

        return new JsonResponse($this->serialize($series, $request->getLocale()));
    }

    #[Route('/admin/api/hive/discount-code-series/{id}', name: 'hive_discount_code_series_delete', methods: ['DELETE'])]
    #[RequiresPermission(PaymentAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)]
    public function delete(string $id): JsonResponse
    {
        $this->find($id, PermissionTypes::EDIT);

        $this->commands->send(new RemoveDiscountCodeSeriesMessage($id));

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    private function find(string $id, string $permission): DiscountCodeSeries
    {
        $series = $this->series->findByUuid($id) ?? throw new NotFoundHttpException();
        $this->formAccess->require($series->getForms(), $permission);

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
            'validFrom' => $this->clock->write($series->getValidFrom()),
            'validUntil' => $this->clock->write($series->getValidUntil()),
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
