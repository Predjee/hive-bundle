<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\Cache;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Twig\Environment;
use Yiggle\Hive\Form\Application\Locale\FormLocaleInterface;
use Yiggle\Hive\Ordering\Domain\Repository\OrderRepositoryInterface;
use Yiggle\Hive\Shared\Application\Admin\Input\BatchInput;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Shared\UserInterface\Admin\ListQuery;
use Yiggle\Hive\Shop\Application\Fulfilment\AddressLines;
use Yiggle\Hive\Shop\Application\Fulfilment\OrderedGoods;
use Yiggle\Hive\Shop\Application\Fulfilment\PackedItem;
use Yiggle\Hive\Submission\Application\Admin\GrantedSubmissions;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;

/**
 * Pages to print and put in the parcel, in the customer's language and without prices, as it may be a gift.
 *
 * @internal
 */
#[AsController]
#[Cache(public: false, noStore: true)]
#[RequiresPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)]
final readonly class PackingSlipAdminController
{
    public const string ROUTE = 'hive_shop_packing_slip';

    public function __construct(
        private GrantedSubmissions $submissions,
        private OrderRepositoryInterface $orders,
        private OrderedGoods $goods,
        private FormLocaleInterface $locale,
        private Environment $twig,
        private SiteClock $clock,
    ) {
    }

    #[Route('/admin/api/hive/shop/orders/{uuid}/packing-slip', name: self::ROUTE, methods: ['GET'])]
    public function one(string $uuid): Response
    {
        return $this->page([$this->slip($uuid) ?? throw new NotFoundHttpException()]);
    }

    /**
     * `?ids=a,b`: a sheet per order. What holds nothing to send is left out.
     */
    #[Route('/admin/api/hive/shop/packing-slips', name: 'hive_shop_packing_slips', methods: ['GET'])]
    public function several(#[MapQueryString] ListQuery $list): Response
    {
        $slips = array_values(array_filter(array_map($this->slip(...), \array_slice($list->ids() ?? [], 0, BatchInput::MAX)), static fn (?array $slip): bool => $slip !== null && $slip['lines'] !== []));

        return $this->page($slips === [] ? throw new NotFoundHttpException() : $slips);
    }

    /**
     * @param non-empty-list<array<string, mixed>> $slips
     */
    private function page(array $slips): Response
    {
        return new Response($this->twig->render('@YiggleHive/shop/packing_slip.html.twig', [
            'locale' => $slips[0]['locale'],
            'slips' => $slips,
        ]));
    }

    /**
     * @return array<string, mixed>|null null without an order
     */
    private function slip(string $uuid): ?array
    {
        $submission = $this->submissions->get($uuid, PermissionTypes::VIEW);
        $order = $this->orders->findBySubmission($submission);
        $locale = $this->locale->of($submission->getForm());

        return $order === null ? null : [
            'locale' => $locale,
            'reference' => $submission->getReference(),
            'date' => $this->clock->dateText($order->getPlacedAt(), $locale),
            'address' => AddressLines::of($order, $locale),
            'lines' => PackedItem::of($this->goods->linesOf($order)),
        ];
    }
}
