<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\UserInterface\Controller\Website;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Returns\Application\AnnouncedReturn;
use Yiggle\Hive\Returns\Application\CustomerOrders;
use Yiggle\Hive\Returns\Application\ReturnLink;
use Yiggle\Hive\Returns\Application\Returns;
use Yiggle\Hive\Returns\Domain\Model\CustomerReturn;
use Yiggle\Hive\Returns\Domain\Repository\ReturnRepositoryInterface;
use Yiggle\Hive\Returns\Domain\ReturnOrigin;
use Yiggle\Hive\Returns\Domain\ReturnReason;
use Yiggle\Hive\Returns\Domain\ReturnRefused;
use Yiggle\Hive\Returns\Domain\ReturnState;
use Yiggle\Hive\Returns\UserInterface\Website\LabelFile;
use Yiggle\Hive\Returns\UserInterface\Website\ReturnGuard;
use Yiggle\Hive\Returns\UserInterface\Website\ReturnPageView;
use Yiggle\Hive\Shared\Domain\WholeNumber;
use Yiggle\Hive\Shared\UserInterface\Http\PageRoute;
use Yiggle\Hive\Shop\Application\Fulfilment\GoodsLeft;

/**
 * What a customer sends back of one order.
 *
 * @internal
 */
#[AsController]
final class ReturnController extends AbstractController
{
    private const string PATH = '/_hive/{_locale}/return/{id}';

    private const array REQUIREMENTS = [
        '_locale' => PageRoute::LOCALE,
        'id' => '[0-9a-fA-F-]{36}',
    ];

    public function __construct(
        private readonly Returns $returns,
        private readonly ReturnPageView $view,
        private readonly ReturnRepositoryInterface $repository,
        private readonly ReturnLink $link,
        private readonly CustomerOrders $orders,
        private readonly ReturnGuard $guard,
    ) {
    }

    #[Route(self::PATH, name: ReturnLink::ROUTE, requirements: self::REQUIREMENTS, methods: ['GET'])]
    public function show(Request $request, string $id): Response
    {
        return $this->page($request, $this->order($request, $id));
    }

    #[Route(self::PATH, name: 'hive_returns_announce', requirements: self::REQUIREMENTS, methods: ['POST'])]
    public function announce(Request $request, string $id): Response
    {
        // Each one makes a label and sends mails, and can be called off and announced again.
        $isAllowed = $this->guard->allows($request);
        $order = $this->order($request, $id);
        if (! $isAllowed) {
            return $this->page($request, $order, 'too_many', Response::HTTP_TOO_MANY_REQUESTS);
        }
        $units = array_intersect_key(self::units($request), array_flip(array_map(static fn (GoodsLeft $left): int => $left->id(), $this->view->possible($order))));
        try {
            $keep = $request->request->getString('keep');
            $keep === '' ? $this->returns->announce($order, new AnnouncedReturn($units, ReturnOrigin::Customer, ReturnReason::tryFrom($request->request->getString('reason')), $request->request->getString('note'))) : $this->keep($order, $keep);
        } catch (ReturnRefused) {
            return $this->page($request, $order, 'nothing_chosen', Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return $this->redirect($request->getRequestUri(), Response::HTTP_SEE_OTHER);
    }

    #[Route('/_hive/{_locale}/return-label/{id}', name: ReturnLink::LABEL_ROUTE, requirements: self::REQUIREMENTS, methods: ['GET'])]
    public function label(Request $request, string $id): Response
    {
        $label = $this->link->isOurs($request->getRequestUri()) ? $this->repository->labelOf($this->repository->get($id)) : null;

        return $label === null ? throw $this->createNotFoundException() : LabelFile::of($label);
    }

    /**
     * They changed their mind while the goods are still at home.
     */
    private function keep(OrderInterface $order, string $returnId): void
    {
        $return = array_find($this->repository->ofSubmission($order->getSubmission()->getUuid()), static fn (CustomerReturn $one): bool => $one->getId() === $returnId);
        if ($return !== null) {
            $this->returns->end($return, ReturnState::Cancelled);
        }
    }

    private function page(Request $request, OrderInterface $order, ?string $problem = null, int $status = Response::HTTP_OK): Response
    {
        return $this->render('@YiggleHive/returns/return.html.twig', [
            ...$this->view->of($order, $request->getLocale()),
            'url' => $request->getRequestUri(),
            'problem' => $problem,
        ], new Response(null, $status, [
            'Referrer-Policy' => 'same-origin',
            // Names, an address and a label: not for who uses this computer next.
            'Cache-Control' => 'private, no-store',
        ]));
    }

    private function order(Request $request, string $id): OrderInterface
    {
        return ($this->link->isOurs($request->getRequestUri()) ? $this->orders->of($id) : null) ?? throw $this->createNotFoundException();
    }

    /**
     * @return array<int, int> by the id of the order line
     */
    private static function units(Request $request): array
    {
        $units = [];
        foreach ($request->request->all('units') as $line => $number) {
            $units[(int) $line] = WholeNumber::of($number) ?? 0;
        }

        return $units;
    }
}
