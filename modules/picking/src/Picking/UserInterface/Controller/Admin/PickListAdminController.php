<?php

declare(strict_types=1);

namespace Yiggle\Hive\Picking\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Twig\Environment;
use Yiggle\Hive\Picking\Application\Admin\PickingAdminKeys;
use Yiggle\Hive\Picking\Application\Orders\AllOrders;
use Yiggle\Hive\Picking\Application\Orders\OrderToPick;
use Yiggle\Hive\Picking\Application\Round\RoundSheet;
use Yiggle\Hive\Picking\Domain\Repository\PickRoundRepositoryInterface;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\Application\Time\SiteClock;

/**
 * A round on paper, for a warehouse without a phone at hand, and the packing slips of its boxes.
 *
 * @internal
 */
#[AsController]
#[RequiresPermission(PickingAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)]
final readonly class PickListAdminController
{
    public function __construct(
        private PickRoundRepositoryInterface $rounds,
        private RoundSheet $sheet,
        private AllOrders $orders,
        private SiteClock $clock,
        private Environment $twig,
    ) {
    }

    #[Route('/admin/api/hive/picking/{id}/list', name: 'hive_picking_list', methods: ['GET'])]
    public function list(string $id, Request $request): Response
    {
        $round = $this->rounds->get($id);
        $locale = $request->getLocale();

        return new Response($this->twig->render('@YiggleHive/picking/pick_list.html.twig', [
            'locale' => $locale,
            'started' => $this->clock->dateTimeText($round->getStartedAt(), $locale),
            'round' => $this->sheet->of($round, $locale),
        ]));
    }

    /**
     * Of every box, or with `?order=` of one: with what is in it, and what comes later.
     */
    #[Route('/admin/api/hive/picking/{id}/packing-slips', name: 'hive_picking_slips', methods: ['GET'])]
    public function slips(string $id, Request $request): Response
    {
        $one = $request->query->getString('order');
        $boxes = array_filter($this->rounds->get($id)->boxes(), static fn (string $order): bool => $one === '' || $order === $one, \ARRAY_FILTER_USE_KEY);

        [$pages, $without] = $this->orders->packingSlips($boxes);
        $plain = $this->orders->ofOrders($without);
        if ($plain !== []) {
            $pages[] = $this->twig->render('@YiggleHive/picking/packing_slip.html.twig', [
                'orders' => $plain,
                'packed' => array_map(static fn (OrderToPick $order): array => $order->packed($boxes[$order->id]), $plain),
                'clock' => $this->clock,
            ]);
        }

        return $pages === [] ? throw new NotFoundHttpException() : new Response(implode('', $pages));
    }

    /**
     * Of an order whose box was packed.
     */
    #[Route('/admin/api/hive/picking/{id}/labels/{orderId}', name: 'hive_picking_label', methods: ['GET'])]
    public function label(string $id, string $orderId): Response
    {
        $label = $this->rounds->get($id)->had($orderId) ? $this->orders->label($orderId) : null;

        return $label === null ? throw new NotFoundHttpException() : new Response($label->content, headers: [
            'Content-Type' => $label->mimeType,
        ]);
    }
}
