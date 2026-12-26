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
use Yiggle\Hive\Discount\Application\Admin\Input\DiscountCodeInput;
use Yiggle\Hive\Discount\Application\Admin\Input\DiscountTermsInput;
use Yiggle\Hive\Discount\Application\Admin\Message\CreateDiscountCodeMessage;
use Yiggle\Hive\Discount\Application\Admin\Message\ModifyDiscountCodeMessage;
use Yiggle\Hive\Discount\Application\Admin\Message\RemoveDiscountCodeMessage;
use Yiggle\Hive\Discount\Domain\Model\DiscountCode;
use Yiggle\Hive\Discount\Domain\Model\DiscountType;
use Yiggle\Hive\Discount\Domain\Repository\DiscountCodeRepositoryInterface;
use Yiggle\Hive\Discount\Domain\Repository\DiscountCodeSeriesRepositoryInterface;
use Yiggle\Hive\Discount\UserInterface\DiscountCodeUsage;
use Yiggle\Hive\Payment\Application\Admin\PaymentAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;
use Yiggle\Hive\Shared\UserInterface\Admin\ListAnswer;
use Yiggle\Hive\Shared\UserInterface\Admin\ListQuery;

/**
 * @internal Discount codes in the Sulu admin, guarded by the payment permission: reads need view, writes edit; a
 *           code limited to forms also needs that permission on each of them.
 *           Writes go as messages over `sulu_message_bus`.
 */
final class DiscountCodeAdminController extends AbstractController
{
    public function __construct(
        private readonly DiscountCodeRepositoryInterface $codes,
        private readonly TranslatorInterface $translator,
        private readonly AdminCommands $commands,
        private readonly DiscountCodeUsage $usage,
        private readonly DiscountCodeSeriesRepositoryInterface $seriesRepository,
        private readonly DiscountFormAccess $formAccess,
    ) {
    }

    #[Route('/admin/api/hive/discount-codes', name: 'hive_discount_codes_list', methods: ['GET'])]
    #[RequiresPermission(PaymentAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function list(#[MapQueryString] ListQuery $list, Request $request): JsonResponse
    {
        $series = trim($request->query->getString('series'));
        if ($series !== '') {
            $this->formAccess->require($this->seriesRepository->findByUuid($series)?->getForms() ?? [], PermissionTypes::VIEW);
        }
        $result = $this->codes->findPage($list->page(), $list->limit(), $list->search(), $series !== '' ? $series : null, $this->formAccess->deniedForms(PermissionTypes::VIEW));
        $locale = $request->getLocale();
        $row = $series !== '' ? $this->seriesRow(...) : fn (DiscountCode $code): array => $this->row($code, $locale);

        return ListAnswer::page(DiscountAdminKeys::RESOURCE_KEY_DISCOUNT_CODES, array_map($row, $result['items']), $result['total'], $list);
    }

    #[Route('/admin/api/hive/discount-codes/{id}', name: 'hive_discount_codes_detail', methods: ['GET'])]
    #[RequiresPermission(PaymentAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function detail(string $id): JsonResponse
    {

        return new JsonResponse($this->serialize($this->find($id, PermissionTypes::VIEW)));
    }

    #[Route('/admin/api/hive/discount-codes', name: 'hive_discount_codes_create', methods: ['POST'])]
    #[RequiresPermission(PaymentAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)]
    public function create(#[MapRequestPayload] DiscountCodeInput $input, #[MapRequestPayload] DiscountTermsInput $terms): JsonResponse
    {
        $this->formAccess->require($terms->forms(), PermissionTypes::EDIT);
        $code = $this->commands->write(new CreateDiscountCodeMessage($input, $terms), DiscountCode::class);

        return new JsonResponse($this->serialize($code), Response::HTTP_CREATED);
    }

    #[Route('/admin/api/hive/discount-codes/{id}', name: 'hive_discount_codes_update', methods: ['PUT'])]
    #[RequiresPermission(PaymentAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)]
    public function update(string $id, #[MapRequestPayload] DiscountCodeInput $input, #[MapRequestPayload] DiscountTermsInput $terms): JsonResponse
    {
        $this->find($id, PermissionTypes::EDIT);
        $this->formAccess->require($terms->forms(), PermissionTypes::EDIT);
        $code = $this->commands->write(new ModifyDiscountCodeMessage($id, $input, $terms), DiscountCode::class);

        return new JsonResponse($this->serialize($code));
    }

    #[Route('/admin/api/hive/discount-codes/{id}', name: 'hive_discount_codes_delete', methods: ['DELETE'])]
    #[RequiresPermission(PaymentAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)]
    public function delete(string $id): JsonResponse
    {
        $this->find($id, PermissionTypes::EDIT);

        $this->commands->send(new RemoveDiscountCodeMessage($id));

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    private function find(string $id, string $permission): DiscountCode
    {
        $code = $this->codes->findByUuid($id) ?? throw new NotFoundHttpException();
        $this->formAccess->require($code->getForms(), $permission);

        return $code;
    }

    /**
     * @return array<string, mixed>
     */
    private function serialize(DiscountCode $code): array
    {
        $data = [
            'id' => $code->getUuid(),
            'code' => $code->getCode(),
            'type' => $code->getType()->value,
            'value' => $code->getType() === DiscountType::Percentage ? (string) $code->getValue() : number_format($code->getValue() / 100, 2, '.', ''),
            ...DiscountConditionFields::of($code->getConditions()),
            'validFrom' => $code->getValidFrom()?->format('Y-m-d\TH:i:s'),
            'validUntil' => $code->getValidUntil()?->format('Y-m-d\TH:i:s'),
            'maxUses' => $code->usage()->maxUses(),
            'uses' => $code->usage()->uses(),
            'forms' => $code->getForms(),
            'active' => $code->isActive(),
        ];

        return $this->seriesFields($code) + $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function seriesFields(DiscountCode $code): array
    {
        $series = $code->getSeries();
        if ($series === null) {
            return [];
        }
        $usedOn = $this->usage->usedOn($code);

        return [
            'active' => $code->isSwitchedOn(),
            'seriesName' => $series->getName(),
            'usedOn' => $usedOn['label'] ?? null,
            'usedOnForm' => $usedOn['form'] ?? null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function seriesRow(DiscountCode $code): array
    {
        return [
            'id' => $code->getUuid(),
            'code' => $code->getCode(),
            'used' => $code->usage()->uses() > 0,
            'usedOn' => $this->usage->usedOn($code)['label'] ?? null,
            'active' => $code->isSwitchedOn(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function row(DiscountCode $code, string $locale): array
    {
        return [
            'id' => $code->getUuid(),
            'code' => $code->getCode(),
            'discount' => DiscountCodeUsage::discountLabel($code->getType(), $code->getValue(), $locale),
            'validUntil' => $code->getValidUntil()?->format(\DATE_ATOM),
            'uses' => $code->usage()->maxUses() === null
                ? (string) $code->usage()->uses()
                : $this->translator->trans('yiggle_hive.commerce.discount_codes.uses_of', [
                    '{used}' => $code->usage()->uses(),
                    '{max}' => $code->usage()->maxUses(),
                ], 'admin', $locale),
            'forms' => $code->getForms() === [] ? $this->translator->trans('yiggle_hive.commerce.discount_codes.all_forms', [], 'admin', $locale) : (string) \count($code->getForms()),
            'active' => $code->isActive(),
        ];
    }
}
